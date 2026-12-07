<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unit_refunds', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('refund_number')->unique();

            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $table->foreignId('official_document_id')->nullable()->constrained('official_documents')->nullOnDelete();
            $table->foreignId('unit_installment_id')->nullable()->constrained('unit_installments')->nullOnDelete();

            $table->string('previous_unit_status')->default('booked');

            // Data konsumen penerima refund
            $table->string('buyer_name');
            $table->string('buyer_nik')->nullable();
            $table->string('buyer_phone')->nullable();
            $table->text('buyer_address')->nullable();

            // Rincian dana
            $table->decimal('total_paid_amount', 18, 2)->default(0);
            $table->decimal('deduction_amount', 18, 2)->default(0);
            $table->decimal('refund_amount', 18, 2)->default(0);

            // Tanggal & metode pencairan
            $table->date('refund_date');
            $table->string('letter_city')->default('Pekanbaru');
            $table->string('refund_method')->default('Transfer Bank');
            $table->string('bank_name')->nullable();
            $table->string('account_number')->nullable();
            $table->string('account_holder')->nullable();

            // Alasan & catatan surat
            $table->text('reason');
            $table->text('notes')->nullable();
            $table->boolean('record_cashflow')->default(true);

            // Penandatangan & audit pembuat
            $table->string('signer_name');
            $table->string('signer_position');
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE unit_installments MODIFY COLUMN status ENUM('berjalan', 'lunas', 'menunggak', 'konversi_cash', 'dibatalkan') NOT NULL DEFAULT 'berjalan'");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('unit_refunds');

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("UPDATE unit_installments SET status = 'berjalan' WHERE status = 'dibatalkan'");
            DB::statement("ALTER TABLE unit_installments MODIFY COLUMN status ENUM('berjalan', 'lunas', 'menunggak', 'konversi_cash') NOT NULL DEFAULT 'berjalan'");
        }
    }
};

