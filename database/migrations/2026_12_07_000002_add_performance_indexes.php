<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function addIndexIfMissing(string $tableName, array $columns, string $indexName): void
    {
        if (!Schema::hasTable($tableName)) {
            return;
        }

        $existing = collect(Schema::getIndexes($tableName))->pluck('name')->all();
        if (in_array($indexName, $existing, true)) {
            return;
        }

        Schema::table($tableName, function (Blueprint $table) use ($columns, $indexName) {
            $table->index($columns, $indexName);
        });
    }

    private function dropIndexIfExists(string $tableName, string $indexName): void
    {
        if (!Schema::hasTable($tableName)) {
            return;
        }

        $existing = collect(Schema::getIndexes($tableName))->pluck('name')->all();
        if (!in_array($indexName, $existing, true)) {
            return;
        }

        Schema::table($tableName, function (Blueprint $table) use ($indexName) {
            $table->dropIndex($indexName);
        });
    }

    public function up(): void
    {
        $this->addIndexIfMissing('cashflow_transactions', ['reference_type', 'reference_id'], 'idx_cashflow_ref_lookup');
        $this->addIndexIfMissing('cashflow_transactions', ['project_id', 'type', 'transaction_date'], 'idx_cashflow_proj_type_date');
        $this->addIndexIfMissing('cashflow_transactions', ['transaction_date'], 'idx_cashflow_trx_date');

        $this->addIndexIfMissing('units', ['project_id', 'status'], 'idx_units_proj_status');
        $this->addIndexIfMissing('units', ['status'], 'idx_units_status');

        $this->addIndexIfMissing('bookings', ['unit_id', 'status'], 'idx_bookings_unit_status');
        $this->addIndexIfMissing('bookings', ['status'], 'idx_bookings_status');

        $this->addIndexIfMissing('unit_installments', ['unit_id', 'status'], 'idx_installments_unit_status');
        $this->addIndexIfMissing('unit_installments', ['status'], 'idx_installments_status');

        $this->addIndexIfMissing('installment_payments', ['payment_date'], 'idx_inst_payments_date');
        $this->addIndexIfMissing('official_documents', ['issued_at'], 'idx_official_docs_issued_at');
        $this->addIndexIfMissing('offer_letters', ['letter_date'], 'idx_offer_letters_date');
        $this->addIndexIfMissing('offer_letters', ['category'], 'idx_offer_letters_category');
        $this->addIndexIfMissing('unit_refunds', ['refund_date'], 'idx_unit_refunds_date');
    }

    public function down(): void
    {
        $this->dropIndexIfExists('cashflow_transactions', 'idx_cashflow_ref_lookup');
        $this->dropIndexIfExists('cashflow_transactions', 'idx_cashflow_proj_type_date');
        $this->dropIndexIfExists('cashflow_transactions', 'idx_cashflow_trx_date');

        $this->dropIndexIfExists('units', 'idx_units_proj_status');
        $this->dropIndexIfExists('units', 'idx_units_status');

        $this->dropIndexIfExists('bookings', 'idx_bookings_unit_status');
        $this->dropIndexIfExists('bookings', 'idx_bookings_status');

        $this->dropIndexIfExists('unit_installments', 'idx_installments_unit_status');
        $this->dropIndexIfExists('unit_installments', 'idx_installments_status');

        $this->dropIndexIfExists('installment_payments', 'idx_inst_payments_date');
        $this->dropIndexIfExists('official_documents', 'idx_official_docs_issued_at');
        $this->dropIndexIfExists('offer_letters', 'idx_offer_letters_date');
        $this->dropIndexIfExists('offer_letters', 'idx_offer_letters_category');
        $this->dropIndexIfExists('unit_refunds', 'idx_unit_refunds_date');
    }
};

