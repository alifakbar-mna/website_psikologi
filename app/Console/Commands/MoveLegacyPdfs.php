<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class MoveLegacyPdfs extends Command
{
    protected $signature = 'cms:move-legacy-pdfs
        {--apply : Salin dan perbarui database}
        {--remove-originals : Hapus sumber setelah salinan diverifikasi}';

    protected $description =
        'Pindahkan PDF resources/pdf ke disk local dengan verifikasi SHA-256';

    public function handle(): int
    {
        if (
            $this->option('remove-originals')
            && ! $this->option('apply')
        ) {
            $this->error(
                '--remove-originals harus disertai --apply.'
            );

            return self::FAILURE;
        }

        if (config('filesystems.disks.local.driver') !== 'local') {
            $this->error(
                'Perintah ini memerlukan disk local dengan driver local.'
            );

            return self::FAILURE;
        }

        try {
            $plan = $this->plan();

            if (! $plan) {
                $this->info(
                    'Tidak ada PDF lama yang perlu dipindahkan.'
                );

                return self::SUCCESS;
            }

            $this->table(
                ['Sumber', 'Tujuan', 'Referensi database'],
                array_map(
                    fn ($item) => [
                        $item['old'],
                        $item['new'],
                        $item['references'],
                    ],
                    $plan
                )
            );

            if (! $this->option('apply')) {
                $this->info(
                    'Pratinjau saja. File dan database belum diubah.'
                );

                return self::SUCCESS;
            }

            // Semua salinan diperiksa sebelum database diubah.
            foreach ($plan as $item) {
                $this->copyVerified($item);
            }

            DB::transaction(function () use ($plan) {
                foreach ($plan as $item) {
                    // Termasuk laporan yang sudah soft delete.
                    DB::table('documents')
                        ->where('pdf_path', $item['old'])
                        ->update([
                            'pdf_path' => $item['new'],
                        ]);
                }
            });

            if ($this->option('remove-originals')) {
                foreach ($plan as $item) {
                    $stillReferenced = DB::table('documents')
                        ->where('pdf_path', $item['old'])
                        ->exists();

                    if ($stillReferenced) {
                        throw new RuntimeException(
                            'Masih ada referensi ke '.$item['old']
                        );
                    }

                    $this->assertHash(
                        $item['source'],
                        $item['hash']
                    );

                    $this->assertHash(
                        Storage::disk('local')->path($item['new']),
                        $item['hash']
                    );

                    if (! File::delete($item['source'])) {
                        throw new RuntimeException(
                            'Sumber gagal dihapus: '.$item['old']
                        );
                    }
                }
            }

            $this->info(
                'Salinan PDF terverifikasi dan jalur database '
                .'telah diperbarui, termasuk laporan arsip.'
            );

            $this->info(
                $this->option('remove-originals')
                    ? 'PDF sumber juga telah dihapus. '
                        .'Riwayat Git belum berubah.'
                    : 'PDF sumber masih dipertahankan.'
            );

            return self::SUCCESS;
        } catch (\Throwable $exception) {
            report($exception);

            $this->error($exception->getMessage());

            $this->warn(
                'Jika gagal, hentikan proses berikutnya. '
                .'Perintah dapat dijalankan ulang setelah '
                .'penyebab diperbaiki.'
            );

            return self::FAILURE;
        }
    }

    private function plan(): array
    {
        $folder = resource_path('pdf');
        $files = [];

        if (is_dir($folder)) {
            foreach (File::files($folder) as $file) {
                if (strtolower($file->getExtension()) !== 'pdf') {
                    continue;
                }

                if ($file->isLink()) {
                    throw new RuntimeException(
                        'Symlink PDF tidak didukung.'
                    );
                }

                $files['pdf/'.$file->getFilename()] =
                    $file->getPathname();
            }
        }

        $references = DB::table('documents')
            ->where('pdf_path', 'like', 'pdf/%')
            ->selectRaw('pdf_path, COUNT(*) as total')
            ->groupBy('pdf_path')
            ->pluck('total', 'pdf_path');

        foreach ($references as $path => $count) {
            if (! isset($files[$path])) {
                throw new RuntimeException(
                    'PDF sumber tidak ditemukan '
                    .'atau jalurnya tidak didukung: '.$path
                );
            }
        }

        $plan = [];

        // PDF tanpa referensi database juga disalin,
        // sehingga tidak tertinggal dalam resources/pdf.
        foreach ($files as $old => $source) {
            $hash = hash_file('sha256', $source);

            if ($hash === false) {
                throw new RuntimeException(
                    'PDF tidak dapat dibaca: '.$old
                );
            }

            $new = 'reports/legacy-'
                .hash('sha256', $old)
                .'.pdf';

            $destination = Storage::disk('local')->path($new);

            if (is_file($destination)) {
                $this->assertHash($destination, $hash);
            }

            $plan[] = compact(
                'old',
                'source',
                'hash',
                'new'
            ) + [
                'references' => (int) ($references[$old] ?? 0),
            ];
        }

        return $plan;
    }

    private function copyVerified(array $item): void
    {
        $disk = Storage::disk('local');

        if ($disk->exists($item['new'])) {
            $this->assertHash(
                $disk->path($item['new']),
                $item['hash']
            );

            return;
        }

        $temporary = 'reports/.migration-'
            .Str::uuid()
            .'.tmp';

        $stream = fopen($item['source'], 'rb');

        if ($stream === false) {
            throw new RuntimeException(
                'PDF sumber gagal dibuka.'
            );
        }

        try {
            if (! $disk->put($temporary, $stream)) {
                throw new RuntimeException(
                    'Salinan sementara gagal disimpan.'
                );
            }

            $this->assertHash(
                $disk->path($temporary),
                $item['hash']
            );

            if (! $disk->move($temporary, $item['new'])) {
                throw new RuntimeException(
                    'PDF tujuan gagal disimpan.'
                );
            }

            $this->assertHash(
                $disk->path($item['new']),
                $item['hash']
            );
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }

            if ($disk->exists($temporary)) {
                $disk->delete($temporary);
            }
        }
    }

    private function assertHash(
        string $path,
        string $expected
    ): void {
        if (
            ! is_file($path)
            || hash_file('sha256', $path) !== $expected
        ) {
            throw new RuntimeException(
                'Verifikasi PDF gagal: '.basename($path)
            );
        }
    }
}