<?php

namespace App\Services;

use App\Models\User;
use App\Support\RoleCatalog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class SetupCleaning
{
    public const TABLES = [
        'jobs' => 'Antrean pekerjaan/email',
        'failed_jobs' => 'Antrean gagal',
        'job_batches' => 'Batch pekerjaan',
        'setup_cleaning_batches' => 'Arsip dan riwayat cleaning lama',
        'temporary_permissions' => 'Seluruh izin sementara',
        'document_requests' => 'Seluruh permohonan akses',
        'bookmarks' => 'Simpanan',
        'likes' => 'Like',
        'activity_logs' => 'Log aktivitas',
        'account_requests' => 'Permohonan akun',
        'user_permissions' => 'Pengecualian izin akun lama',
        'role_permissions' => 'Pengaturan izin role',
        'documents' => 'Laporan aktif dan arsip',
        'categories' => 'Kategori aktif dan arsip',
        'notifications' => 'Notifikasi database',
        'password_reset_tokens' => 'Token reset akun',
        'sessions' => 'Sesi login lama',
        'cache' => 'Cache database',
        'cache_locks' => 'Lock cache database',
        'users' => 'Semua akun selain akunmu',
        'cms_roles' => 'Role direset menjadi empat role bawaan',
    ];

    public function summary(User $actor): array
    {
        $this->guard($actor);

        $tables = [];

        foreach (self::TABLES as $table => $label) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $query = DB::table($table);

            if ($table === 'users') {
                $query->where('id', '!=', $actor->id);
            }

            $tables[] = [
                'label' => $label,
                'count' => $query->count(),
            ];
        }

        $files = [];

        foreach ($this->files() as $path => $label) {
            $files[$label] = ($files[$label] ?? 0) + 1;
        }

        return [
            'tables' => $tables,
            'files' => $files,
        ];
    }

    public function clean(User $actor): void
    {
        $this->guard($actor);

        if (
            ! app()->isDownForMaintenance()
            || config('app.maintenance.driver', 'file') !== 'file'
        ) {
            throw ValidationException::withMessages([
                'cleaning' => 'Jalankan php artisan down sebelum hard cleaning. '
                    .'Maintenance harus memakai driver file.',
            ]);
        }

        if (
            ! in_array(
                config('queue.default'),
                ['database', 'sync', 'null'],
                true
            )
        ) {
            throw ValidationException::withMessages([
                'cleaning' => 'Antrean eksternal belum didukung. '
                    .'Gunakan antrean database sebelum cleaning.',
            ]);
        }

        $sessionDriver = config('session.driver');

        $cacheDriver = config(
            'cache.stores.'.config('cache.default').'.driver'
        );

        if (
            ! in_array(
                $sessionDriver,
                ['database', 'file', 'array'],
                true
            )
            || ! in_array(
                $cacheDriver,
                ['database', 'file', 'array'],
                true
            )
        ) {
            throw ValidationException::withMessages([
                'cleaning' => 'Hard cleaning ini mendukung session/cache '
                    .'database, file, atau array. '
                    .'Backend lain harus dibersihkan terpisah.',
            ]);
        }

        foreach ([
            'session.connection',
            'cache.stores.database.connection',
            'queue.connections.database.connection',
            'queue.failed.database',
        ] as $key) {
            $connection = config($key);

            if (
                $connection
                && $connection !== config('database.default')
            ) {
                throw ValidationException::withMessages([
                    'cleaning' => 'Koneksi '.$key
                        .' berbeda dari database aplikasi. '
                        .'Samakan konfigurasi sebelum cleaning.',
                ]);
            }
        }

        if (
            Schema::hasTable('jobs')
            && DB::table('jobs')
                ->whereNotNull('reserved_at')
                ->exists()
        ) {
            throw ValidationException::withMessages([
                'cleaning' => 'Masih ada job yang ditandai sedang diproses. '
                    .'Hentikan worker dan selesaikan job tersebut '
                    .'sebelum cleaning.',
            ]);
        }

        $files = $this->files();

        foreach (array_keys($files) as $path) {
            if (! is_writable(dirname($path))) {
                throw ValidationException::withMessages([
                    'cleaning' => 'Folder tidak dapat ditulis: '
                        .dirname($path),
                ]);
            }
        }

        File::ensureDirectoryExists(
            storage_path('framework'),
            0755,
            true
        );

        $lock = fopen(
            storage_path('framework/cms-hard-clean.lock'),
            'c+'
        );

        if (! $lock || ! flock($lock, LOCK_EX | LOCK_NB)) {
            if (is_resource($lock)) {
                fclose($lock);
            }

            throw ValidationException::withMessages([
                'cleaning' => 'Cleaning lain sedang berjalan. '
                    .'Tunggu sampai selesai.',
            ]);
        }

        try {
            DB::transaction(function () use ($actor) {
                $current = User::lockForUpdate()
                    ->findOrFail($actor->id);

                abort_unless($current->isSetupAdmin(), 404);

                foreach (array_keys(self::TABLES) as $table) {
                    if (! Schema::hasTable($table)) {
                        continue;
                    }

                    $query = DB::table($table);

                    if ($table === 'users') {
                        $query->where('id', '!=', $actor->id);
                    }

                    // Query Builder menghapus permanen,
                    // termasuk baris yang sudah soft delete.
                    $query->delete();
                }

                foreach ([
                    'admin' => 'ADMIN',
                    'dosen' => 'DOSEN',
                    'asdos' => 'ASDOS',
                    'mahasiswa' => 'MAHASISWA',
                    'laboran' => 'LABORAN',
                ] as $slug => $name) {
                    DB::table('cms_roles')->insert([
                        'slug' => $slug,
                        'name' => $name,
                        'is_protected' => in_array(
                            $slug,
                            ['admin', 'mahasiswa'],
                            true
                        ),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }, 3);

            // Database dan filesystem tidak berbagi transaksi.
            // Jika penghapusan file gagal, cleaning bisa diulang.
            foreach (array_keys($files) as $path) {
                if (
                    (is_file($path) || is_link($path))
                    && ! File::delete($path)
                ) {
                    throw new RuntimeException(
                        'Data database sudah dibersihkan, '
                        .'tetapi file gagal dihapus: '.$path
                    );
                }
            }

            app(RoleCatalog::class)->refresh();
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    private function guard(User $actor): void
    {
        abort_unless(
            User::find($actor->id)?->isSetupAdmin(),
            404
        );
    }

    private function files(): array
    {
        $directories = [
            'PDF private' => \Illuminate\Support\Facades\Storage::disk('local')
                ->path('reports'),

            'PDF watermark sementara' => \Illuminate\Support\Facades\Storage::disk('local')
                ->path('pdf-view'),

            'PDF resources lama' => resource_path('pdf'),

            'PDF public lama' => storage_path('app/public/reports'),

            'Log aplikasi' => storage_path('logs'),

            'File sesi lama' => config(
                'session.files',
                storage_path('framework/sessions')
            ),

            'Cache file' => config(
                'cache.stores.file.path',
                storage_path('framework/cache/data')
            ),

            'Cache tampilan' => config(
                'view.compiled',
                storage_path('framework/views')
            ),
        ];

        $files = [];

        foreach ($directories as $label => $directory) {
            if (
                ! is_string($directory)
                || ! is_dir($directory)
            ) {
                continue;
            }

            if (is_link($directory)) {
                throw new RuntimeException(
                    'Folder cleaning tidak boleh berupa symlink.'
                );
            }

            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator(
                    $directory,
                    \FilesystemIterator::SKIP_DOTS
                ),
                \RecursiveIteratorIterator::SELF_FIRST
            );

            foreach ($iterator as $file) {
                if ($file->isLink()) {
                    throw new RuntimeException(
                        'Symlink ditemukan pada folder cleaning. '
                        .'Hapus tautannya terlebih dahulu.'
                    );
                }

                if (
                    $file->isFile()
                    && $file->getFilename() !== '.gitignore'
                ) {
                    $files[$file->getPathname()] = $label;
                }
            }
        }

        return $files;
    }
}