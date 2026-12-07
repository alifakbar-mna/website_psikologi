<?php

namespace App\Services;

use App\Support\RoleCatalog;
use DOMDocument;
use DOMXPath;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use ZipArchive;

class MemberWorkbook
{
    public const HEADERS = [
        'Nama Lengkap',
        'Email Google',
        'Role',
        'Angkatan',
    ];

    private function xml(string $text): DOMXPath
    {
        if (
            stripos($text, '<!DOCTYPE') !== false
            || stripos($text, '<!ENTITY') !== false
        ) {
            throw new RuntimeException(
                'XML tidak diperbolehkan.'
            );
        }

        $document = new DOMDocument;

        $previous = libxml_use_internal_errors(true);

        try {
            if (! $document->loadXML($text, LIBXML_NONET)) {
                throw new RuntimeException('XML rusak.');
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        $xpath = new DOMXPath($document);

        $xpath->registerNamespace(
            's',
            'http://schemas.openxmlformats.org/spreadsheetml/2006/main'
        );

        return $xpath;
    }

    private function escape(string $value): string
    {
        return htmlspecialchars(
            $value,
            ENT_QUOTES | ENT_XML1,
            'UTF-8'
        );
    }

    private function validHeaders(array $headers): bool
    {
        if (count($headers) !== 4) {
            return false;
        }

        // Menerima "Role" dari template lama dan
        // "Role (ADMIN, DOSEN, ...)" dari template baru.
        if (
            preg_match(
                '/^Role(?:\s*\([A-Z0-9_,\s]+\))?$/i',
                $headers[2]
            ) !== 1
        ) {
            return false;
        }

        $headers[2] = 'Role';

        return $headers === self::HEADERS;
    }

    public function read(string $path): array
    {
        $zip = new ZipArchive;

        if ($zip->open($path) !== true) {
            throw ValidationException::withMessages([
                'workbook' => 'File Excel tidak valid.',
            ]);
        }

        try {
            if ($zip->numFiles > 200) {
                throw new RuntimeException(
                    'Terlalu banyak bagian file.'
                );
            }

            $totalSize = 0;

            for ($index = 0; $index < $zip->numFiles; $index++) {
                $info = $zip->statIndex($index);

                if ($info === false) {
                    throw new RuntimeException(
                        'Bagian file Excel tidak dapat dibaca.'
                    );
                }

                $totalSize += $info['size'];

                if ($totalSize > 20 * 1024 * 1024) {
                    throw new RuntimeException(
                        'Isi file terlalu besar.'
                    );
                }
            }

            $sharedStrings = [];

            $sharedXml = $zip->getFromName(
                'xl/sharedStrings.xml'
            );

            if ($sharedXml !== false) {
                $sharedXPath = $this->xml($sharedXml);

                foreach ($sharedXPath->query('//s:si') as $item) {
                    $value = '';

                    foreach (
                        $sharedXPath->query('.//s:t', $item) as $text
                    ) {
                        $value .= $text->textContent;
                    }

                    $sharedStrings[] = $value;
                }
            }

            $workbookXPath = $this->xml(
                $zip->getFromName('xl/workbook.xml') ?: ''
            );

            $firstSheet = $workbookXPath
                ->query('//s:sheets/s:sheet')
                ->item(0);

            if (! $firstSheet) {
                throw new RuntimeException(
                    'Sheet tidak ditemukan.'
                );
            }

            $relationshipId = $firstSheet->getAttributeNS(
                'http://schemas.openxmlformats.org/officeDocument/2006/relationships',
                'id'
            );

            $relationshipXPath = $this->xml(
                $zip->getFromName(
                    'xl/_rels/workbook.xml.rels'
                ) ?: ''
            );

            $target = null;

            foreach (
                $relationshipXPath->query(
                    '//*[local-name()="Relationship"]'
                ) as $relationship
            ) {
                if (
                    $relationship->getAttribute('Id')
                        === $relationshipId
                    && $relationship->getAttribute('TargetMode')
                        !== 'External'
                ) {
                    $target = $relationship->getAttribute(
                        'Target'
                    );
                }
            }

            if (
                ! $target
                || str_contains($target, '..')
                || str_contains($target, ':')
            ) {
                throw new RuntimeException(
                    'Sheet tidak valid.'
                );
            }

            $target = str_starts_with($target, '/')
                ? ltrim($target, '/')
                : 'xl/'.$target;

            $sheetXPath = $this->xml(
                $zip->getFromName($target) ?: ''
            );

            $rows = [];

            foreach (
                $sheetXPath->query('//s:sheetData/s:row') as $row
            ) {
                $values = ['', '', '', ''];

                foreach (
                    $sheetXPath->query('s:c', $row) as $cell
                ) {
                    if ($sheetXPath->query('s:f', $cell)->length) {
                        throw new RuntimeException(
                            'Gunakan nilai teks/angka, bukan formula.'
                        );
                    }

                    if (
                        ! preg_match(
                            '/^([A-Z]+)[0-9]+$/',
                            $cell->getAttribute('r'),
                            $matches
                        )
                    ) {
                        continue;
                    }

                    $column = $matches[1];

                    $value = $sheetXPath->evaluate(
                        'string(s:v)',
                        $cell
                    );

                    if ($cell->getAttribute('t') === 's') {
                        $value = $sharedStrings[(int) $value] ?? '';
                    }

                    if ($cell->getAttribute('t') === 'inlineStr') {
                        $value = '';

                        foreach (
                            $sheetXPath->query(
                                's:is//s:t',
                                $cell
                            ) as $text
                        ) {
                            $value .= $text->textContent;
                        }
                    }

                    if (
                        ! in_array(
                            $column,
                            ['A', 'B', 'C', 'D'],
                            true
                        )
                    ) {
                        if (trim($value) !== '') {
                            throw new RuntimeException(
                                'Gunakan tepat empat kolom template.'
                            );
                        }

                        continue;
                    }

                    $values[ord($column) - 65] = trim($value);
                }

                if (implode('', $values) === '') {
                    continue;
                }

                $rows[] = [
                    'line' => (int) $row->getAttribute('r'),
                    'values' => $values,
                ];

                // Satu header dan maksimal 1000 anggota.
                if (count($rows) > 1001) {
                    throw new RuntimeException(
                        'Maksimal 1000 anggota.'
                    );
                }
            }

            if (
                ! $rows
                || ! $this->validHeaders($rows[0]['values'])
            ) {
                throw new RuntimeException(
                    'Gunakan header Nama Lengkap, Email Google, '
                        .'Role atau Role (daftar pilihan), dan Angkatan.'
                );
            }

            array_shift($rows);

            if (! $rows) {
                throw new RuntimeException(
                    'Belum ada anggota pada file.'
                );
            }

            return $rows;
        } catch (\Throwable $exception) {
            throw ValidationException::withMessages([
                'workbook' => 'Excel tidak dapat diimpor: '
                    .$exception->getMessage(),
            ]);
        } finally {
            $zip->close();
        }
    }

    public function template(): string
    {
        $roles = array_keys(
            app(RoleCatalog::class)->options()
        );

        $roles = array_values(
            array_filter(
                $roles,
                fn ($role) => ! in_array(
                    $role,
                    ['setup_admin', 'setup_disabled'],
                    true
                )
            )
        );

        $choices = array_map(
            fn ($role) => mb_strtoupper($role, 'UTF-8'),
            $roles
        );

        $headers = self::HEADERS;

        $headers[2] = $choices
            ? 'Role ('.implode(', ', $choices).')'
            : 'Role';

        $cells = '';

        foreach ($headers as $index => $header) {
            $column = chr(65 + $index);

            $cells .= '<c r="'.$column.'1" t="inlineStr">'
                .'<is><t>'.$this->escape($header).'</t></is>'
                .'</c>';
        }

        $entries = [
            '[Content_Types].xml' =>
                '<?xml version="1.0" encoding="UTF-8"?>'
                .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                .'<Default Extension="xml" ContentType="application/xml"/>'
                .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                .'</Types>',

            '_rels/.rels' =>
                '<?xml version="1.0" encoding="UTF-8"?>'
                .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
                .'</Relationships>',

            'xl/workbook.xml' =>
                '<?xml version="1.0" encoding="UTF-8"?>'
                .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                .'<sheets>'
                .'<sheet name="Anggota" sheetId="1" r:id="rId1"/>'
                .'</sheets>'
                .'</workbook>',

            'xl/_rels/workbook.xml.rels' =>
                '<?xml version="1.0" encoding="UTF-8"?>'
                .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
                .'</Relationships>',

            'xl/worksheets/sheet1.xml' =>
                '<?xml version="1.0" encoding="UTF-8"?>'
                .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                .'<cols>'
                .'<col min="1" max="2" width="32" customWidth="1"/>'
                .'<col min="3" max="3" width="85" customWidth="1"/>'
                .'<col min="4" max="4" width="16" customWidth="1"/>'
                .'</cols>'
                .'<sheetData>'
                .'<row r="1">'.$cells.'</row>'
                .'</sheetData>'
                .'</worksheet>',
        ];

        $path = tempnam(sys_get_temp_dir(), 'cms-xlsx-');

        if ($path === false) {
            throw new RuntimeException(
                'File template sementara tidak dapat dibuat.'
            );
        }

        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            @unlink($path);

            throw new RuntimeException(
                'Template Excel tidak dapat dibuat.'
            );
        }

        try {
            foreach ($entries as $name => $content) {
                if (! $zip->addFromString($name, $content)) {
                    throw new RuntimeException(
                        'Gagal menulis template Excel.'
                    );
                }
            }
        } catch (\Throwable $exception) {
            $zip->close();
            @unlink($path);

            throw $exception;
        }

        if (! $zip->close()) {
            @unlink($path);

            throw new RuntimeException(
                'Template Excel tidak dapat diselesaikan.'
            );
        }

        return $path;
    }
}