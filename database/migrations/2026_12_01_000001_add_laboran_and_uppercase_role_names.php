<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            DB::table('cms_roles')->insertOrIgnore([
                'slug' => 'laboran',
                'name' => 'LABORAN',
                'description' => 'Petugas laboratorium. Hak akses diatur melalui halaman Hak Akses.',
                'is_protected' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('cms_roles')
                ->orderBy('id')
                ->get(['id', 'name'])
                ->each(function ($role) {
                    DB::table('cms_roles')
                        ->where('id', $role->id)
                        ->update([
                            'name' => mb_strtoupper(
                                trim($role->name),
                                'UTF-8'
                            ),
                            'updated_at' => now(),
                        ]);
                });
        });
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Migrasi ini bersifat forward-only. '
                .'Role LABORAN mungkin sudah digunakan oleh anggota.'
        );
    }
};