<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('unit_refunds', function (Blueprint $table) {
            $table->date('estimated_refund_date')->nullable()->after('refund_date');
            $table->string('estimated_refund_note', 255)->nullable()->after('estimated_refund_date');
            $table->index('estimated_refund_date', 'idx_unit_refunds_est_date');
        });

        Schema::create('general_receipts', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('receipt_number', 100)->unique();
            $table->enum('category', ['unit', 'gaji', 'operasional', 'lainnya'])->default('lainnya');
            $table->enum('type', ['masuk', 'keluar'])->default('masuk');
            $table->date('receipt_date');
            $table->string('receipt_city', 80)->default('Pekanbaru');
            $table->string('party_name', 180);
            $table->string('party_phone', 40)->nullable();
            $table->string('party_address', 500)->nullable();
            $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->string('payment_for', 500);
            $table->decimal('amount', 18, 2)->default(0);
            $table->string('payment_method', 60)->default('Transfer Bank');
            $table->string('bank_name', 100)->nullable();
            $table->string('reference_no', 100)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('record_cashflow')->default(false);
            $table->string('signer_name', 180);
            $table->string('signer_position', 180);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('receipt_date', 'idx_gen_receipts_date');
            $table->index(['category', 'type'], 'idx_gen_receipts_cat_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('general_receipts');

        Schema::table('unit_refunds', function (Blueprint $table) {
            $table->dropIndex('idx_unit_refunds_est_date');
            $table->dropColumn(['estimated_refund_date', 'estimated_refund_note']);
        });
    }
};

