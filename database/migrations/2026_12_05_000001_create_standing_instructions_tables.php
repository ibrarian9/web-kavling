<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('standing_instructions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('letter_number');
            $table->string('letter_city')->default('Pekanbaru');
            $table->date('letter_date');

            // Identitas pembuat surat (diambil otomatis dari akun login)
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('signer_name');
            $table->string('signer_position');
            $table->text('signer_address');

            // Detail pemindahbukuan sumber & tujuan
            $table->string('source_bank_name')->default('PT. Bank Tabungan Negara ( Persero ) Cabang Syariah Pekanbaru');
            $table->string('source_account_number')->default('7541000346');
            $table->string('source_account_name')->default('PT. ATLANTIK PERKASA ABADI');
            $table->boolean('use_custom_paragraph_amount')->default(false);
            $table->decimal('paragraph_amount', 18, 2)->default(0);
            $table->decimal('total_amount', 18, 2)->default(0);
            $table->string('purpose_description')->default('pengurangan pokok kredit');
            $table->string('dest_account_name')->default('PT. ATLANTIK PERKASA ABADI');
            $table->string('dest_bank_name')->default('Bank BTN');
            $table->string('dest_account_number')->default('3901320011504');

            // Penandatangan pihak bank
            $table->string('approver_1_institution')->nullable();
            $table->string('approver_1_name')->nullable();
            $table->string('approver_1_title')->nullable();
            $table->string('approver_2_institution')->nullable();
            $table->string('approver_2_name')->nullable();
            $table->string('approver_2_title')->nullable();

            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('standing_instruction_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('standing_instruction_id')->constrained('standing_instructions')->cascadeOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->unsignedInteger('sort_order')->default(1);
            $table->string('consumer_name');
            $table->string('block_number');
            $table->string('shm_imb_number')->default('-');
            $table->decimal('transfer_amount', 18, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('standing_instruction_items');
        Schema::dropIfExists('standing_instructions');
    }
};

