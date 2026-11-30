<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class SetupAdmin extends Command
{
    protected $signature =
        'cms:setup-admin {action : create, disable, atau delete} {email}';

    protected $description =
        'Kelola super admin sementara khusus lingkungan lokal';

    public function handle(): int
    {
        if (! app()->environment('local')) {
            $this->error(
                'Perintah ini hanya tersedia ketika APP_ENV=local.'
            );

            return self::FAILURE;
        }

        $email = strtolower(trim((string) $this->argument('email')));
        $action = $this->argument('action');

        $invalidEmail = Validator::make(
            ['email' => $email],
            ['email' => 'required|email|max:255']
        )->fails();

        if (
            ! in_array($action, ['create', 'disable', 'delete'], true)
            || $invalidEmail
        ) {
            $this->error(
                'Gunakan create, disable, atau delete '
                    .'dengan alamat email yang valid.'
            );

            return self::FAILURE;
        }

        if ($action === 'create') {
            if (! config('setup.enabled')) {
                $this->error(
                    'Aktifkan CMS_SETUP_ENABLED=true pada .env, '
                        .'lalu jalankan php artisan config:clear.'
                );

                return self::FAILURE;
            }

            $user = User::withTrashed()
                ->where('email', $email)
                ->first();

            if (
                $user
                && ! in_array(
                    $user->role,
                    ['setup_admin', 'setup_disabled'],
                    true
                )
            ) {
                $this->error(
                    'Email ini sudah menjadi anggota biasa. '
                        .'Gunakan akun Google khusus testing '
                        .'agar akun tersebut tidak tertimpa.'
                );

                return self::FAILURE;
            }

            $user ??= new User([
                'email' => $email,
                'name' => 'Super Admin Testing',
            ]);

            if ($user->exists && $user->trashed()) {
                $user->restore();
                $user->deleted_batch_id = null;
            }

            $user->role = 'setup_admin';
            $user->is_registered_by_admin = true;
            $user->save();

            $this->info(
                'Super admin siap. Login menggunakan Google '
                    .'dengan email: '.$email
            );

            $this->line('Panel pengujian: '.url('/setup'));

            return self::SUCCESS;
        }

        $user = User::where('email', $email)
            ->whereIn('role', ['setup_admin', 'setup_disabled'])
            ->first();

        if (! $user) {
            $this->error(
                'Akun super admin sementara tidak ditemukan. '
                    .'Akun biasa tidak diubah.'
            );

            return self::FAILURE;
        }

        if ($action === 'disable') {
            $user->update(['role' => 'setup_disabled']);

            $this->clearSessions($user->id);

            $this->info(
                'Hak super admin dicabut. '
                    .'Akun tidak memiliki hak akses bawaan.'
            );

            return self::SUCCESS;
        }

        $successor = User::where('role', 'admin')
            ->get()
            ->first(
                fn (User $admin) =>
                    $admin->permits('manage_users')
                    && $admin->permits('manage_permissions')
            );

        if (! $successor) {
            $this->error(
                'Buat admin permanen dengan izin Kelola Pengguna '
                    .'dan Hak Akses terlebih dahulu.'
            );

            return self::FAILURE;
        }

        if (! $this->confirm(
            'Arsipkan akun testing '.$email
                .'? Akun anggota lain tetap dipertahankan.',
            false
        )) {
            return self::SUCCESS;
        }

        DB::transaction(function () use ($user) {
            $this->clearSessions($user->id);
            $user->delete();
        });

        $this->info(
            'Akun testing diarsipkan. '
                .'Nonaktifkan CMS_SETUP_ENABLED pada .env.'
        );

        return self::SUCCESS;
    }

    private function clearSessions(int $userId): void
    {
        if (Schema::hasTable('sessions')) {
            DB::table('sessions')
                ->where('user_id', $userId)
                ->delete();
        }
    }
}