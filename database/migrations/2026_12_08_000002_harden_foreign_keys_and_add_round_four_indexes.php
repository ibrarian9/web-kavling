<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Foreign keys pointing to users/workers that previously used ON DELETE CASCADE
     * and could wipe company financial/project history if a user or worker was deleted.
     *
     * @var array<int, array{0: string, 1: string, 2: string, 3: string}>
     */
    private array $auditForeignKeys = [
        ['approvals', 'approver_id', 'users', 'approvals_approver_id_foreign'],
        ['bookings', 'created_by', 'users', 'bookings_created_by_foreign'],
        ['cashflow_transactions', 'created_by', 'users', 'cashflow_transactions_created_by_foreign'],
        ['company_debts', 'created_by', 'users', 'company_debts_created_by_foreign'],
        ['company_debt_payments', 'created_by', 'users', 'company_debt_payments_created_by_foreign'],
        ['company_receivables', 'created_by', 'users', 'company_receivables_created_by_foreign'],
        ['daily_activity_reports', 'user_id', 'users', 'daily_activity_reports_user_id_foreign'],
        ['installment_payments', 'created_by', 'users', 'installment_payments_created_by_foreign'],
        ['manual_invoices', 'created_by', 'users', 'manual_invoices_created_by_foreign'],
        ['offer_letters', 'created_by', 'users', 'offer_letters_created_by_foreign'],
        ['official_documents', 'issued_by', 'users', 'official_documents_issued_by_foreign'],
        ['price_proposals', 'proposed_by', 'users', 'price_proposals_proposed_by_foreign'],
        ['projects', 'created_by', 'users', 'projects_created_by_foreign'],
        ['project_payments', 'created_by', 'users', 'project_payments_created_by_foreign'],
        ['receivable_payments', 'created_by', 'users', 'receivable_payments_created_by_foreign'],
        ['units', 'created_by', 'users', 'units_created_by_foreign'],
        ['unit_commissions', 'created_by', 'users', 'unit_commissions_created_by_foreign'],
        ['unit_refunds', 'created_by', 'users', 'unit_refunds_created_by_foreign'],
        ['weekly_material_purchases', 'pengawas_id', 'users', 'weekly_material_purchases_pengawas_id_foreign'],
        ['weekly_material_purchases', 'worker_id', 'workers', 'weekly_material_purchases_worker_id_foreign'],
        ['worker_unit_payrolls', 'worker_id', 'workers', 'worker_unit_payrolls_worker_id_foreign'],
    ];

    public function up(): void
    {
        // C1: Convert destructive ON DELETE CASCADE audit FKs to nullable ON DELETE SET NULL
        foreach ($this->auditForeignKeys as [$tableName, $column, $refTable, $constraintName]) {
            Schema::table($tableName, function (Blueprint $table) use ($constraintName) {
                $table->dropForeign($constraintName);
            });

            Schema::table($tableName, function (Blueprint $table) use ($column, $refTable, $constraintName) {
                $table->unsignedBigInteger($column)->nullable()->change();
                $table->foreign($column, $constraintName)
                    ->references('id')
                    ->on($refTable)
                    ->nullOnDelete();
            });
        }

        // M2: Add missing performance indexes confirmed via EXPLAIN
        Schema::table('employee_payroll_payments', function (Blueprint $table) {
            $table->index(['payroll_year', 'payroll_month'], 'idx_emp_payroll_year_month');
        });

        Schema::table('unit_commission_payments', function (Blueprint $table) {
            $table->index('payment_date', 'idx_ucp_payment_date');
        });

        Schema::table('company_debt_payments', function (Blueprint $table) {
            $table->index('payment_date', 'idx_cdp_payment_date');
        });

        Schema::table('receivable_payments', function (Blueprint $table) {
            $table->index('payment_date', 'idx_rp_payment_date');
        });

        Schema::table('project_payments', function (Blueprint $table) {
            $table->index('payment_date', 'idx_ppay_payment_date');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->index('booking_date', 'idx_bookings_booking_date');
        });

        Schema::table('manual_invoices', function (Blueprint $table) {
            $table->index(['status', 'type'], 'idx_mi_status_type');
            $table->index('invoice_date', 'idx_mi_invoice_date');
        });
    }

    public function down(): void
    {
        Schema::table('manual_invoices', function (Blueprint $table) {
            $table->dropIndex('idx_mi_status_type');
            $table->dropIndex('idx_mi_invoice_date');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex('idx_bookings_booking_date');
        });

        Schema::table('project_payments', function (Blueprint $table) {
            $table->dropIndex('idx_ppay_payment_date');
        });

        Schema::table('receivable_payments', function (Blueprint $table) {
            $table->dropIndex('idx_rp_payment_date');
        });

        Schema::table('company_debt_payments', function (Blueprint $table) {
            $table->dropIndex('idx_cdp_payment_date');
        });

        Schema::table('unit_commission_payments', function (Blueprint $table) {
            $table->dropIndex('idx_ucp_payment_date');
        });

        Schema::table('employee_payroll_payments', function (Blueprint $table) {
            $table->dropIndex('idx_emp_payroll_year_month');
        });

        foreach (array_reverse($this->auditForeignKeys) as [$tableName, $column, $refTable, $constraintName]) {
            Schema::table($tableName, function (Blueprint $table) use ($constraintName) {
                $table->dropForeign($constraintName);
            });

            Schema::table($tableName, function (Blueprint $table) use ($column, $refTable, $constraintName) {
                $table->foreign($column, $constraintName)
                    ->references('id')
                    ->on($refTable)
                    ->cascadeOnDelete();
            });
        }
    }
};

