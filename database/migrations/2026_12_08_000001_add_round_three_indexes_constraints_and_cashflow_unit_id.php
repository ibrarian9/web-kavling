<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Deduplicate any existing duplicate employee payroll periods (keep row with receipt photo / lowest ID)
        $duplicateGroups = DB::table('employee_payroll_payments')
            ->select('employee_salary_id', 'payroll_year', 'payroll_month')
            ->groupBy('employee_salary_id', 'payroll_year', 'payroll_month')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicateGroups as $group) {
            $rows = DB::table('employee_payroll_payments')
                ->where('employee_salary_id', $group->employee_salary_id)
                ->where('payroll_year', $group->payroll_year)
                ->where('payroll_month', $group->payroll_month)
                ->orderByRaw('CASE WHEN receipt_photo_path IS NOT NULL THEN 0 ELSE 1 END, id ASC')
                ->get();

            $keep = $rows->shift();
            if ($keep && $keep->cashflow_transaction_id) {
                DB::table('cashflow_transactions')
                    ->where('id', $keep->cashflow_transaction_id)
                    ->whereNull('reference_id')
                    ->update([
                        'reference_type' => \App\Models\EmployeePayrollPayment::class,
                        'reference_id' => $keep->id,
                    ]);
            }

            foreach ($rows as $dup) {
                DB::table('employee_payroll_payments')->where('id', $dup->id)->delete();
                if ($dup->cashflow_transaction_id) {
                    DB::table('cashflow_transactions')->where('id', $dup->cashflow_transaction_id)->delete();
                }
            }
        }

        // Backfill reference_id on legacy employee payroll cashflow rows where reference_id was null
        $unlinkedPayrolls = DB::table('employee_payroll_payments')
            ->whereNotNull('cashflow_transaction_id')
            ->select('id', 'cashflow_transaction_id')
            ->get();

        foreach ($unlinkedPayrolls as $row) {
            DB::table('cashflow_transactions')
                ->where('id', $row->cashflow_transaction_id)
                ->whereNull('reference_id')
                ->update([
                    'reference_type' => \App\Models\EmployeePayrollPayment::class,
                    'reference_id' => $row->id,
                ]);
        }

        // 2. Add missing UNIQUE constraints to prevent duplicate payrolls, unit codes, and offer letters
        Schema::table('employee_payroll_payments', function (Blueprint $table) {
            $table->unique(['employee_salary_id', 'payroll_year', 'payroll_month'], 'unq_emp_payroll_period');
        });

        Schema::table('units', function (Blueprint $table) {
            $table->unique(['project_id', 'code'], 'unq_units_project_code');
        });

        Schema::table('offer_letters', function (Blueprint $table) {
            $table->unique('letter_number', 'offer_letters_letter_number_unique');
        });

        // 3. Add indexed unit_id FK on cashflow_transactions & backfill from reference tables
        Schema::table('cashflow_transactions', function (Blueprint $table) {
            $table->foreignId('unit_id')->nullable()->after('project_id')->constrained('units')->nullOnDelete();
            $table->index(['unit_id', 'transaction_date'], 'idx_cashflow_unit_date');
        });

        $this->backfillCashflowUnitIds();

        // 4. Add missing performance indexes confirmed via EXPLAIN
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->index('created_at', 'idx_activity_logs_created');
            $table->index(['action', 'created_at'], 'idx_activity_logs_action_created');
        });

        Schema::table('weekly_material_purchases', function (Blueprint $table) {
            $table->index(['payment_status', 'purchase_date'], 'idx_mat_status_date');
            $table->index(['project_id', 'payment_status'], 'idx_mat_proj_status');
        });

        Schema::table('worker_unit_payrolls', function (Blueprint $table) {
            $table->index('status', 'idx_wup_status');
            $table->index(['project_id', 'status'], 'idx_wup_proj_status');
        });

        Schema::table('worker_salary_payments', function (Blueprint $table) {
            $table->index('payment_date', 'idx_wsp_payment_date');
        });

        Schema::table('unit_commissions', function (Blueprint $table) {
            $table->index('status', 'idx_uc_status');
            $table->index(['project_id', 'status'], 'idx_uc_proj_status');
        });

        Schema::table('company_debts', function (Blueprint $table) {
            $table->index(['status', 'debt_date'], 'idx_debts_status_date');
        });

        Schema::table('company_receivables', function (Blueprint $table) {
            $table->index(['status', 'loan_date'], 'idx_rec_status_date');
        });

        Schema::table('price_proposals', function (Blueprint $table) {
            $table->index('status', 'idx_pp_status');
            $table->index(['unit_id', 'status'], 'idx_pp_unit_status');
        });

        Schema::table('daily_activity_reports', function (Blueprint $table) {
            $table->index('report_date', 'idx_dar_report_date');
            $table->index(['user_id', 'report_date'], 'idx_dar_user_date');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->index(['role', 'is_active'], 'idx_users_role_active');
        });
    }

    private function backfillCashflowUnitIds(): void
    {
        DB::statement(
            "UPDATE cashflow_transactions
             SET unit_id = (SELECT id FROM units WHERE units.id = cashflow_transactions.reference_id LIMIT 1)
             WHERE unit_id IS NULL AND reference_type = ? AND reference_id IS NOT NULL",
            [\App\Models\Unit::class]
        );

        DB::statement(
            "UPDATE cashflow_transactions
             SET unit_id = (SELECT unit_id FROM bookings WHERE bookings.id = cashflow_transactions.reference_id LIMIT 1)
             WHERE unit_id IS NULL AND reference_type = ? AND reference_id IS NOT NULL",
            [\App\Models\Booking::class]
        );

        DB::statement(
            "UPDATE cashflow_transactions
             SET unit_id = (SELECT unit_id FROM unit_installments WHERE unit_installments.id = cashflow_transactions.reference_id LIMIT 1)
             WHERE unit_id IS NULL AND reference_type = ? AND reference_id IS NOT NULL",
            [\App\Models\UnitInstallment::class]
        );

        DB::statement(
            "UPDATE cashflow_transactions
             SET unit_id = (
                 SELECT ui.unit_id
                 FROM installment_payments ip
                 INNER JOIN unit_installments ui ON ui.id = ip.unit_installment_id
                 WHERE ip.id = cashflow_transactions.reference_id
                 LIMIT 1
             )
             WHERE unit_id IS NULL AND reference_type = ? AND reference_id IS NOT NULL",
            [\App\Models\InstallmentPayment::class]
        );

        DB::statement(
            "UPDATE cashflow_transactions
             SET unit_id = (SELECT unit_id FROM weekly_material_purchases WHERE weekly_material_purchases.id = cashflow_transactions.reference_id LIMIT 1)
             WHERE unit_id IS NULL AND reference_type = ? AND reference_id IS NOT NULL",
            [\App\Models\WeeklyMaterialPurchase::class]
        );

        DB::statement(
            "UPDATE cashflow_transactions
             SET unit_id = (
                 SELECT wup.unit_id
                 FROM worker_salary_payments wsp
                 INNER JOIN worker_unit_payrolls wup ON wup.id = wsp.worker_unit_payroll_id
                 WHERE wsp.id = cashflow_transactions.reference_id
                 LIMIT 1
             )
             WHERE unit_id IS NULL AND reference_type = ? AND reference_id IS NOT NULL",
            [\App\Models\WorkerSalaryPayment::class]
        );

        DB::statement(
            "UPDATE cashflow_transactions
             SET unit_id = (SELECT unit_id FROM unit_commissions WHERE unit_commissions.id = cashflow_transactions.reference_id LIMIT 1)
             WHERE unit_id IS NULL AND reference_type = ? AND reference_id IS NOT NULL",
            [\App\Models\UnitCommission::class]
        );

        DB::statement(
            "UPDATE cashflow_transactions
             SET unit_id = (
                 SELECT uc.unit_id
                 FROM unit_commission_payments ucp
                 INNER JOIN unit_commissions uc ON uc.id = ucp.unit_commission_id
                 WHERE ucp.id = cashflow_transactions.reference_id
                 LIMIT 1
             )
             WHERE unit_id IS NULL AND reference_type = ? AND reference_id IS NOT NULL",
            [\App\Models\UnitCommissionPayment::class]
        );

        DB::statement(
            "UPDATE cashflow_transactions
             SET unit_id = (SELECT unit_id FROM manual_invoices WHERE manual_invoices.id = cashflow_transactions.reference_id LIMIT 1)
             WHERE unit_id IS NULL AND reference_type = ? AND reference_id IS NOT NULL",
            [\App\Models\ManualInvoice::class]
        );

        DB::statement(
            "UPDATE cashflow_transactions
             SET unit_id = (SELECT unit_id FROM unit_refunds WHERE unit_refunds.id = cashflow_transactions.reference_id LIMIT 1)
             WHERE unit_id IS NULL AND reference_type = ? AND reference_id IS NOT NULL",
            [\App\Models\UnitRefund::class]
        );
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('idx_users_role_active');
        });

        Schema::table('daily_activity_reports', function (Blueprint $table) {
            $table->dropIndex('idx_dar_report_date');
            $table->dropIndex('idx_dar_user_date');
        });

        Schema::table('price_proposals', function (Blueprint $table) {
            $table->dropIndex('idx_pp_status');
            $table->dropIndex('idx_pp_unit_status');
        });

        Schema::table('company_receivables', function (Blueprint $table) {
            $table->dropIndex('idx_rec_status_date');
        });

        Schema::table('company_debts', function (Blueprint $table) {
            $table->dropIndex('idx_debts_status_date');
        });

        Schema::table('unit_commissions', function (Blueprint $table) {
            $table->dropIndex('idx_uc_status');
            $table->dropIndex('idx_uc_proj_status');
        });

        Schema::table('worker_salary_payments', function (Blueprint $table) {
            $table->dropIndex('idx_wsp_payment_date');
        });

        Schema::table('worker_unit_payrolls', function (Blueprint $table) {
            $table->dropIndex('idx_wup_status');
            $table->dropIndex('idx_wup_proj_status');
        });

        Schema::table('weekly_material_purchases', function (Blueprint $table) {
            $table->dropIndex('idx_mat_status_date');
            $table->dropIndex('idx_mat_proj_status');
        });

        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropIndex('idx_activity_logs_created');
            $table->dropIndex('idx_activity_logs_action_created');
        });

        Schema::table('cashflow_transactions', function (Blueprint $table) {
            $table->dropIndex('idx_cashflow_unit_date');
            $table->dropConstrainedForeignId('unit_id');
        });

        Schema::table('offer_letters', function (Blueprint $table) {
            $table->dropUnique('offer_letters_letter_number_unique');
        });

        Schema::table('units', function (Blueprint $table) {
            $table->dropUnique('unq_units_project_code');
        });

        Schema::table('employee_payroll_payments', function (Blueprint $table) {
            $table->dropUnique('unq_emp_payroll_period');
        });
    }
};

