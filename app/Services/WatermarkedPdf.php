<?php

namespace App\Services;

use App\Models\Document;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use TCPDF;

class WatermarkedPdf
{
    public function make(Document $document, User $user): string
    {
        $relative = (string) $document->pdf_path;

        $source = realpath(
            Storage::disk('local')->path($relative)
        );

        $root = realpath(
            Storage::disk('local')->path('reports')
        );

        if (
            ! str_starts_with($relative, 'reports/')
            || ! $source
            || ! $root
            || ! str_starts_with(
                $source,
                $root.DIRECTORY_SEPARATOR
            )
            || ! is_file($source)
        ) {
            throw new RuntimeException(
                'PDF tidak ditemukan di penyimpanan private.'
            );
        }

        $binary = $this->binary();

        $directory = Storage::disk('local')->path('pdf-view');

        File::ensureDirectoryExists(
            $directory,
            0700,
            true
        );

        $token = (string) Str::uuid();

        $stamp = $directory.'/stamp-'.$token.'.pdf';
        $output = $directory.'/view-'.$token.'.pdf';

        try {
            $this->stamp($stamp);

            $inspection = $this->run([
                $binary,
                '--json',
                '--json-key=attachments',
                $source,
            ]);

            $info = json_decode(
                $inspection->getOutput(),
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            $attachments = array_keys(
                $info['attachments'] ?? []
            );

            if (count($attachments) > 250) {
                throw new RuntimeException(
                    'Terlalu banyak lampiran tertanam.'
                );
            }

            $arguments = [
                $binary,
                $source,
            ];

            foreach ($attachments as $key) {
                $arguments[] = '--remove-attachment='.$key;
            }

            $arguments = array_merge($arguments, [
                '--overlay',
                $stamp,
                '--from=',
                '--repeat=1',
                '--',
                $output,
            ]);

            $this->run($arguments);

            if (
                ! is_file($output)
                || filesize($output) < 5
                || file_get_contents(
                    $output,
                    false,
                    null,
                    0,
                    5
                ) !== '%PDF-'
            ) {
                throw new RuntimeException(
                    'PDF watermark gagal dibuat.'
                );
            }

            chmod($output, 0600);

            return $output;
        } catch (\Throwable $exception) {
            File::delete($output);

            throw $exception;
        } finally {
            File::delete($stamp);
        }
    }

    private function binary(): string
    {
        $configured = config('pdf.qpdf_binary');

        if (
            is_string($configured)
            && $configured !== ''
        ) {
            if (
                ! is_file($configured)
                || ! is_executable($configured)
            ) {
                throw new RuntimeException(
                    'PDF_QPDF_BINARY tidak menunjuk executable yang valid.'
                );
            }

            return $configured;
        }

        $binary = (new ExecutableFinder)->find(
            'qpdf',
            null,
            [
                '/opt/homebrew/bin',
                '/usr/local/bin',
                '/usr/bin',
            ]
        );

        if (! $binary) {
            throw new RuntimeException(
                'QPDF tidak ditemukan oleh proses PHP.'
            );
        }

        return $binary;
    }

    private function run(array $arguments): Process
    {
        $process = new Process($arguments);

        $process->setTimeout(
            (float) config('pdf.process_timeout', 45)
        );

        $process->run();

        if (
            ! in_array(
                $process->getExitCode(),
                [0, 3],
                true
            )
        ) {
            throw new RuntimeException(
                'QPDF gagal memproses dokumen: '
                .mb_substr(
                    $process->getErrorOutput(),
                    0,
                    1200
                )
            );
        }

        return $process;
    }

    private function stamp(string $path): void
    {
        $pdf = new TCPDF(
            'P',
            'mm',
            'A4',
            true,
            'UTF-8',
            false
        );

        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);

        $pdf->SetMargins(0, 0, 0);
        $pdf->SetAutoPageBreak(false, 0);

        $pdf->SetCreator('Case Management System');
        $pdf->SetTitle('Watermark akses laporan');

        $pdf->AddPage();

        $pdf->SetTextColor(75, 95, 85);
        $pdf->SetAlpha(0.12);
        $pdf->SetFont('dejavusans', 'B', 13);

        $text = 'Psikologi Universitas Ciputra Surabaya';

        foreach ([45, 110, 175, 240] as $y) {
            $pdf->StartTransform();

            $pdf->Rotate(25, 105, $y);
            $pdf->SetXY(5, $y);

            $pdf->Cell(
                200,
                8,
                $text,
                0,
                0,
                'C',
                false,
                '',
                1
            );

            $pdf->StopTransform();
        }

        $bytes = $pdf->Output(
            'watermark.pdf',
            'S'
        );

        if (
            file_put_contents(
                $path,
                $bytes,
                LOCK_EX
            ) === false
        ) {
            throw new RuntimeException(
                'Watermark sementara gagal disimpan.'
            );
        }

        chmod($path, 0600);
    }
}