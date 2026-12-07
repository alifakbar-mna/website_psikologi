<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('cms_roles')) {
            Schema::create('cms_roles', function (Blueprint $table) {
                $table->id();
                $table->string('slug', 32)->unique();
                $table->string('name', 80)->unique();
                $table->string('description', 500)->nullable();
                $table->boolean('is_protected')->default(false);
                $table->softDeletes()->index();
                $table->uuid('deleted_batch_id')->nullable()->index();
                $table->timestamps();
            });
        }

        foreach ([
            'admin' => 'Admin',
            'dosen' => 'Dosen',
            'asdos' => 'ASDOS',
            'mahasiswa' => 'Mahasiswa',
        ] as $slug => $name) {
            DB::table('cms_roles')->insertOrIgnore([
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

        DB::table('user_permissions')
            ->whereNull('deleted_at')
            ->update([
                'deleted_at' => now(),
                'deleted_batch_id' => null,
            ]);
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Migration role bersifat forward-only. Gunakan backup jika mengembalikan versi.'
        );
    }
};