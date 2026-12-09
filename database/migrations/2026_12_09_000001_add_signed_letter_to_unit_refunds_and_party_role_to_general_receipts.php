<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('unit_refunds', function (Blueprint $table) {
            $table->string('signed_letter_path', 255)->nullable()->after('signer_position');
            $table->string('signed_letter_original_name', 255)->nullable()->after('signed_letter_path');
            $table->timestamp('signed_letter_uploaded_at')->nullable()->after('signed_letter_original_name');
            $table->foreignId('signed_letter_uploaded_by')
                ->nullable()
                ->after('signed_letter_uploaded_at')
                ->constrained('users')
                ->nullOnDelete();
        });

        Schema::table('general_receipts', function (Blueprint $table) {
            $table->string('party_role', 30)->default('pihak_kedua')->after('type');
        });
    }

    public function down(): void
    {
        Schema::table('general_receipts', function (Blueprint $table) {
            $table->dropColumn('party_role');
        });

        Schema::table('unit_refunds', function (Blueprint $table) {
            $table->dropConstrainedForeignId('signed_letter_uploaded_by');
            $table->dropColumn([
                'signed_letter_path',
                'signed_letter_original_name',
                'signed_letter_uploaded_at',
            ]);
        });
    }
};

