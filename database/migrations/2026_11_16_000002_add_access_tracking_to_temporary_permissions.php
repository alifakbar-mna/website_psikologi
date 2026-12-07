<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('temporary_permissions', function (Blueprint $table) {
            $table->string('source_type', 20)
                ->nullable()
                ->index();

            $table->foreignId('document_request_id')
                ->nullable()
                ->constrained('document_requests')
                ->restrictOnDelete();

            $table->text('revocation_reason')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('temporary_permissions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('document_request_id');

            $table->dropColumn([
                'source_type',
                'revocation_reason',
            ]);
        });
    }
};