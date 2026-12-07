<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tables = [
            'users',
            'categories',
            'documents',
            'document_requests',
            'temporary_permissions',
            'bookmarks',
            'likes',
            'activity_logs',
            'account_requests',
            'role_permissions',
            'user_permissions',
        ];

        foreach ($tables as $name) {
            if (! Schema::hasColumn($name, 'deleted_at')) {
                Schema::table($name, function (Blueprint $table) {
                    $table->softDeletes()->index();
                });
            }

            if (! Schema::hasColumn($name, 'deleted_batch_id')) {
                Schema::table($name, function (Blueprint $table) {
                    $table->uuid('deleted_batch_id')->nullable()->index();
                });
            }
        }

        Schema::create('setup_cleaning_batches', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->string('status', 20)->default('preview');
            $table->longText('items');
            $table->text('counts');
            $table->timestamp('expires_at');
            $table->timestamp('restored_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Migration arsip bersifat forward-only. '
            .'Gunakan backup untuk mengembalikan skema beserta datanya.'
        );
    }
};