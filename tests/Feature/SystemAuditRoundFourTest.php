<?php

use App\Actions\Cashflow\DeleteCashflowTransactionAction;
use App\Actions\Installments\ConvertInstallmentToCashAction;
use App\Enums\UnitStatus;
use App\Livewire\Cashflow\Index as CashflowIndex;
use App\Livewire\Dashboard;
use App\Livewire\EmployeeSalaries\Index as EmployeeSalariesIndex;
use App\Livewire\Installments\Index as InstallmentsIndex;
use App\Livewire\ManualInvoices\Index as ManualInvoicesIndex;
use App\Livewire\Payables\Index as PayablesIndex;
use App\Livewire\Projects\Show as ProjectsShow;
use App\Livewire\UnitRefunds\Index as UnitRefundsIndex;
use App\Livewire\Units\Index as UnitsIndex;
use App\Livewire\Units\Show as UnitsShow;
use App\Livewire\Users\Index as UsersIndex;
use App\Livewire\Workers\Index as WorkersIndex;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\CashflowTransaction;
use App\Models\CompanyDebt;
use App\Models\CompanyDebtPayment;
use App\Models\DailyActivityReport;
use App\Models\EmployeePayrollPayment;
use App\Models\EmployeeSalary;
use App\Models\InstallmentPayment;
use App\Models\ManualInvoice;
use App\Models\Project;
use App\Models\Unit;
use App\Models\UnitCommission;
use App\Models\UnitCommissionPayment;
use App\Models\UnitInstallment;
use App\Models\User;
use App\Models\WeeklyMaterialPurchase;
use App\Models\Worker;
use App\Models\WorkerSalaryPayment;
use App\Models\WorkerUnitPayroll;
use App\Services\OrphanCashflowAuditor;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach (['founder', 'supervisor', 'admin', 'finance', 'marketing', 'pengawas_project'] as $r) {
        Role::findOrCreate($r, 'web');
    }

    $this->founder = User::create([
        'name' => 'Founder R4',
        'email' => 'founder_r4@example.com',
        'password' => bcrypt('password'),
        'role' => 'founder',
        'phone' => '08111111101',
        'is_active' => true,
    ]);
    $this->founder->assignRole('founder');

    $this->supervisor = User::create([
        'name' => 'Supervisor R4',
        'email' => 'supervisor_r4@example.com',
        'password' => bcrypt('password'),
        'role' => 'supervisor',
        'phone' => '08111111102',
        'is_active' => true,
    ]);
    $this->supervisor->assignRole('supervisor');

    $this->finance = User::create([
        'name' => 'Finance R4',
        'email' => 'finance_r4@example.com',
        'password' => bcrypt('password'),
        'role' => 'finance',
        'phone' => '08111111103',
        'is_active' => true,
    ]);
    $this->finance->assignRole('finance');

    $this->pengawas = User::create([
        'name' => 'Pengawas R4',
        'email' => 'pengawas_r4@example.com',
        'password' => bcrypt('password'),
        'role' => 'pengawas_project',
        'phone' => '08111111104',
        'is_active' => true,
    ]);
    $this->pengawas->assignRole('pengawas_project');

    $this->project = Project::create([
        'name' => 'Proyek Audit R4',
        'location' => 'Pekanbaru',
        'standard_land_area' => 100,
        'excess_price_per_sqm' => 1000000,
        'base_price' => 150000000,
        'total_project_price' => 500000000,
        'status' => 'aktif',
        'created_by' => $this->founder->id,
    ]);

    $this->unit = Unit::create([
        'project_id' => $this->project->id,
        'code' => 'R4-01',
        'category' => 'kavling',
        'type' => 'kavling',
        'land_area' => 100,
        'land_length' => 10,
        'land_width' => 10,
        'status' => 'tersedia',
        'hpp' => 150000000,
        'final_selling_price' => 150000000,
        'created_by' => $this->founder->id,
    ]);
});

// =========================================================================
// C1: Foreign Key ON DELETE SET NULL + App Guards + EmployeeSalary Cleanup
// =========================================================================

test('C1: hard-deleting a user or worker preserves financial and operational records via ON DELETE SET NULL', function () {
    $tempUser = User::create([
        'name' => 'Temp Author',
        'email' => 'temp_author_r4@example.com',
        'password' => bcrypt('password'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $proj = Project::create([
        'name' => 'Proyek Temp Author',
        'location' => 'Riau',
        'standard_land_area' => 100,
        'excess_price_per_sqm' => 500000,
        'base_price' => 100000000,
        'total_project_price' => 300000000,
        'status' => 'aktif',
        'created_by' => $tempUser->id,
    ]);

    $cf = CashflowTransaction::create([
        'project_id' => $proj->id,
        'type' => 'masuk',
        'category' => 'operasional',
        'amount' => 1500000,
        'transaction_date' => now()->toDateString(),
        'description' => 'Manual test cashflow R4',
        'created_by' => $tempUser->id,
    ]);

    $worker = Worker::create([
        'name' => 'Tukang Temp R4',
        'type' => 'tukang',
        'status' => 'active',
        'created_by' => $tempUser->id,
    ]);

    $payroll = WorkerUnitPayroll::create([
        'worker_id' => $worker->id,
        'unit_id' => $this->unit->id,
        'project_id' => $this->project->id,
        'agreed_salary' => 5000000,
        'status' => 'berjalan',
        'created_by' => $tempUser->id,
    ]);

    $mat = WeeklyMaterialPurchase::create([
        'project_id' => $this->project->id,
        'unit_id' => $this->unit->id,
        'worker_id' => $worker->id,
        'item_name' => 'Semen R4',
        'quantity' => 10,
        'unit_measure' => 'sak',
        'unit_price' => 70000,
        'total_price' => 700000,
        'purchase_date' => now()->toDateString(),
        'payment_status' => 'lunas',
        'pengawas_id' => $tempUser->id,
    ]);

    // Direct DB/Model delete must NOT wipe financial/project/payroll rows
    $tempUser->delete();
    $worker->delete();

    expect($proj->fresh())->not->toBeNull()
        ->and($proj->fresh()->created_by)->toBeNull()
        ->and($cf->fresh())->not->toBeNull()
        ->and($cf->fresh()->created_by)->toBeNull()
        ->and($payroll->fresh())->not->toBeNull()
        ->and($payroll->fresh()->worker_id)->toBeNull()
        ->and($mat->fresh())->not->toBeNull()
        ->and($mat->fresh()->worker_id)->toBeNull();
});

test('C1: Users and Workers Livewire delete actions block deletion when historical records exist', function () {
    $authorUser = User::create([
        'name' => 'Has History User',
        'email' => 'history_user_r4@example.com',
        'password' => bcrypt('password'),
        'role' => 'admin',
        'is_active' => true,
    ]);
    $authorUser->assignRole('admin');

    CashflowTransaction::create([
        'project_id' => $this->project->id,
        'type' => 'masuk',
        'category' => 'operasional',
        'amount' => 500000,
        'transaction_date' => now()->toDateString(),
        'description' => 'History Guard Test',
        'created_by' => $authorUser->id,
    ]);

    Livewire::actingAs($this->founder)
        ->test(UsersIndex::class)
        ->call('deleteUser', $authorUser->id);

    expect(User::find($authorUser->id))->not->toBeNull();

    $worker = Worker::create([
        'name' => 'Worker With Payroll',
        'type' => 'tukang',
        'status' => 'active',
        'created_by' => $this->founder->id,
    ]);

    WorkerUnitPayroll::create([
        'worker_id' => $worker->id,
        'unit_id' => $this->unit->id,
        'project_id' => $this->project->id,
        'agreed_salary' => 3000000,
        'status' => 'berjalan',
        'created_by' => $this->founder->id,
    ]);

    Livewire::actingAs($this->founder)
        ->test(WorkersIndex::class)
        ->call('delete', $worker->id);

    expect(Worker::find($worker->id))->not->toBeNull();
});

test('C1: deleting EmployeeSalary cleans up linked payroll cashflow transactions without orphans', function () {
    $salary = EmployeeSalary::create([
        'employee_name' => 'Staf Cleanup R4',
        'employee_type' => 'staf',
        'position' => 'Admin',
        'basic_salary' => 4000000,
        'allowance' => 500000,
        'bonus' => 0,
        'deductions' => 0,
        'net_salary' => 4500000,
        'created_by' => $this->founder->id,
    ]);

    Livewire::actingAs($this->founder)
        ->test(EmployeeSalariesIndex::class)
        ->call('openPaymentModal', $salary->id)
        ->set('payroll_month', 5)
        ->set('payroll_year', 2026)
        ->set('payment_date', '2026-05-25')
        ->call('processPayment');

    expect(EmployeePayrollPayment::where('employee_salary_id', $salary->id)->count())->toBe(1);
    expect(CashflowTransaction::where('reference_type', EmployeePayrollPayment::class)->count())->toBe(1);

    Livewire::actingAs($this->founder)
        ->test(EmployeeSalariesIndex::class)
        ->call('deleteSalaryStandard', $salary->id);

    expect(EmployeeSalary::find($salary->id))->toBeNull();
    expect(EmployeePayrollPayment::where('employee_salary_id', $salary->id)->count())->toBe(0);
    expect(CashflowTransaction::where('reference_type', EmployeePayrollPayment::class)->count())->toBe(0);
    expect(OrphanCashflowAuditor::audit())->toBeEmpty();
});

// =========================================================================
// C4: Role-Gate Pengawas Project on DAR PDF & Installments
// =========================================================================

test('C4: pengawas_project is forbidden from DAR PDF export and Installments module', function () {
    $this->actingAs($this->pengawas)
        ->get(route('daily-activity-reports.export-pdf'))
        ->assertForbidden();

    $this->actingAs($this->pengawas)
        ->get(route('installments.index'))
        ->assertForbidden();
});

// =========================================================================
// C5: Partial UnitCommission (berjalan) Included in Payables Filter & KPI
// =========================================================================

test('C5: partially paid unit commission appears in belum_lunas filter and unpaid KPI totals', function () {
    $comm = UnitCommission::create([
        'unit_id' => $this->unit->id,
        'project_id' => $this->project->id,
        'seller_name' => 'Agen Partial R4',
        'percentage' => 5,
        'commission_amount' => 10000000,
        'paid_amount' => 3000000,
        'status' => 'berjalan',
        'created_by' => $this->founder->id,
    ]);

    Livewire::actingAs($this->founder)
        ->test(PayablesIndex::class)
        ->set('activeTab', 'unit_commissions')
        ->set('filter_status', 'belum_lunas')
        ->assertViewHas('totalUnpaidCommissions', 7000000.0)
        ->assertViewHas('unitCommissions', fn ($paginator) => $paginator->getCollection()->contains('id', $comm->id));
});

// =========================================================================
// H1: ConvertInstallmentToCash Idempotency, Linkage, LUNAS & Edit Net-DP
// =========================================================================

test('H1: ConvertInstallmentToCashAction is idempotent, links cashflow to InstallmentPayment, and counts unit as sold', function () {
    $this->unit->update(['status' => 'terjual']);

    $inst = UnitInstallment::create([
        'unit_id' => $this->unit->id,
        'total_price' => 150000000,
        'down_payment' => 30000000,
        'installment_count' => 12,
        'installment_amount' => 10000000,
        'start_date' => now()->toDateString(),
        'status' => 'berjalan',
        'created_by' => $this->founder->id,
    ]);

    $this->actingAs($this->founder);
    $action = app(ConvertInstallmentToCashAction::class);

    // Execute twice to verify idempotency
    $action->execute($inst->id, [
        'cash_payment_amount' => 120000000,
        'cash_payment_date' => now()->toDateString(),
        'cash_payment_method' => 'Transfer Bank',
        'cash_notes' => 'Pelunasan 1',
    ]);
    $action->execute($inst->id, [
        'cash_payment_amount' => 120000000,
        'cash_payment_date' => now()->toDateString(),
        'cash_payment_method' => 'Transfer Bank',
        'cash_notes' => 'Pelunasan 2 (dup)',
    ]);

    $payments = InstallmentPayment::where('unit_installment_id', $inst->id)->get();
    expect($payments)->toHaveCount(1);

    $cf = CashflowTransaction::where('reference_type', InstallmentPayment::class)
        ->where('reference_id', $payments->first()->id)
        ->get();
    expect($cf)->toHaveCount(1)
        ->and((float) $cf->first()->amount)->toBe(120000000.0);

    expect($this->unit->fresh()->status)->toBe(UnitStatus::LUNAS->value)
        ->and(UnitStatus::isSold($this->unit->fresh()->status))->toBeTrue();

    Livewire::actingAs($this->founder)
        ->test(Dashboard::class)
        ->assertViewHas('soldUnits', fn ($count) => $count >= 1);
});

test('H1: editing unit installment scheme subtracts already-paid booking fee from DP cashflow', function () {
    $this->unit->update(['status' => 'booked']);

    Booking::create([
        'project_id' => $this->project->id,
        'unit_id' => $this->unit->id,
        'buyer_name' => 'Pembeli R4',
        'buyer_phone' => '08123456789',
        'booking_amount' => 5000000,
        'dp_amount' => 5000000,
        'booking_date' => now()->toDateString(),
        'status' => 'active',
        'created_by' => $this->founder->id,
    ]);

    $inst = UnitInstallment::create([
        'unit_id' => $this->unit->id,
        'total_price' => 150000000,
        'down_payment' => 20000000,
        'installment_count' => 12,
        'installment_amount' => 10833333,
        'start_date' => now()->toDateString(),
        'status' => 'berjalan',
        'created_by' => $this->founder->id,
    ]);

    CashflowTransaction::create([
        'project_id' => $this->project->id,
        'type' => 'masuk',
        'category' => 'penjualan_unit',
        'amount' => 15000000,
        'transaction_date' => now()->toDateString(),
        'description' => 'DP Awal',
        'reference_type' => UnitInstallment::class,
        'reference_id' => $inst->id,
        'created_by' => $this->founder->id,
    ]);

    Livewire::actingAs($this->founder)
        ->test(UnitsShow::class, ['id' => $this->unit->id])
        ->set('setup_total_price', 150000000)
        ->set('setup_down_payment', 30000000)
        ->set('setup_installment_count', 12)
        ->set('setup_installment_amount', 10000000)
        ->set('setup_start_date', now()->toDateString())
        ->call('saveSetupInstallment');

    $dpCf = CashflowTransaction::where('reference_type', UnitInstallment::class)
        ->where('reference_id', $inst->id)
        ->first();

    // Net DP must be 30,000,000 - 5,000,000 (booking fee) = 25,000,000
    expect((float) $dpCf->amount)->toBe(25000000.0);
});

// =========================================================================
// H2: Projects\Show::deleteUnit & CascadeDeletionService Commission Cleanup
// =========================================================================

test('H2: Projects Show deleteUnit cascades commissions, payments, and cashflows leaving zero orphans', function () {
    $comm = UnitCommission::create([
        'unit_id' => $this->unit->id,
        'project_id' => $this->project->id,
        'seller_name' => 'Agen Cascade R4',
        'percentage' => 3,
        'commission_amount' => 4500000,
        'paid_amount' => 2000000,
        'status' => 'berjalan',
        'created_by' => $this->founder->id,
    ]);

    $pay = UnitCommissionPayment::create([
        'unit_commission_id' => $comm->id,
        'amount' => 2000000,
        'payment_date' => now()->toDateString(),
        'payment_method' => 'Transfer Bank',
        'created_by' => $this->founder->id,
    ]);

    CashflowTransaction::create([
        'project_id' => $this->project->id,
        'type' => 'keluar',
        'category' => 'operasional',
        'amount' => 2000000,
        'transaction_date' => now()->toDateString(),
        'description' => 'Cicilan Komisi Cascade R4',
        'reference_type' => UnitCommissionPayment::class,
        'reference_id' => $pay->id,
        'created_by' => $this->founder->id,
    ]);

    Livewire::actingAs($this->founder)
        ->test(ProjectsShow::class, ['id' => $this->project->id])
        ->call('deleteUnit', $this->unit->id);

    expect(Unit::find($this->unit->id))->toBeNull()
        ->and(UnitCommission::find($comm->id))->toBeNull()
        ->and(UnitCommissionPayment::find($pay->id))->toBeNull()
        ->and(CashflowTransaction::where('reference_type', UnitCommissionPayment::class)->where('reference_id', $pay->id)->exists())->toBeFalse()
        ->and(OrphanCashflowAuditor::audit())->toBeEmpty();
});

// =========================================================================
// H4: Transactional saveBooking Guards + Cashflow & deleteCommission Log
// =========================================================================

test('H4: Units Show saveBooking records cashflow, blocks booking sold unit, and deleteCommission logs real amount', function () {
    Livewire::actingAs($this->founder)
        ->test(UnitsShow::class, ['id' => $this->unit->id])
        ->set('buyer_name', 'Pembeli Booking R4')
        ->set('buyer_phone', '081299998888')
        ->set('booking_date', now()->toDateString())
        ->set('booking_amount', 5000000)
        ->call('saveBooking');

    $booking = Booking::where('unit_id', $this->unit->id)->first();
    expect($booking)->not->toBeNull();
    expect(CashflowTransaction::where('reference_type', Booking::class)->where('reference_id', $booking->id)->count())->toBe(1);

    // Now mark unit as terjual and attempt booking via Units\Index -> must be rejected
    $this->unit->update(['status' => 'terjual']);

    Livewire::actingAs($this->founder)
        ->test(UnitsIndex::class)
        ->set('bookingUnitId', $this->unit->id)
        ->set('buyer_name', 'Pembeli Ganda')
        ->set('buyer_phone', '081200000000')
        ->set('booking_date', now()->toDateString())
        ->set('booking_amount', 3000000)
        ->call('saveBooking');

    expect(Booking::where('unit_id', $this->unit->id)->count())->toBe(1);

    // deleteCommission must log real commission_amount (not 0)
    $comm = UnitCommission::create([
        'unit_id' => $this->unit->id,
        'project_id' => $this->project->id,
        'seller_name' => 'Agen Log R4',
        'percentage' => 2.5,
        'commission_amount' => 3750000,
        'paid_amount' => 0,
        'status' => 'belum_dibayar',
        'created_by' => $this->founder->id,
    ]);

    Livewire::actingAs($this->founder)
        ->test(UnitsShow::class, ['id' => $this->unit->id])
        ->call('deleteCommission', $comm->id);

    $log = ActivityLog::where('action', 'COMMISSION_DELETED')->latest('id')->first();
    expect($log)->not->toBeNull()
        ->and($log->description)->toContain('3.750.000');
});

// =========================================================================
// H5: Material Category, Payroll Edit Loan Deduction, Commission Reversal & Refund Filter
// =========================================================================

test('H5: material cashflow uses material category, payroll edit preserves loan_deduction, partial commission reverses to berjalan, and refunds exclude draft/batal', function () {
    // 1. Material cashflow category = 'material'
    Livewire::actingAs($this->founder)
        ->test(UnitsShow::class, ['id' => $this->unit->id])
        ->set('material_store_name', 'TB Makmur R4')
        ->set('material_purchase_date', now()->toDateString())
        ->set('material_payment_status', 'lunas')
        ->set('materialRows', [[
            'item_name' => 'Bata Merah R4',
            'quantity' => 100,
            'unit_measure' => 'pcs',
            'unit_price' => 1500,
        ]])
        ->call('saveMaterialPurchase');

    $matCf = CashflowTransaction::where('reference_type', WeeklyMaterialPurchase::class)->latest('id')->first();
    expect($matCf)->not->toBeNull()
        ->and($matCf->category)->toBe('material');

    // 2. Payroll edit preserves loan_deduction
    $worker = Worker::create(['name' => 'Mandor R4', 'type' => 'mandor', 'status' => 'active', 'created_by' => $this->founder->id]);
    $payroll = WorkerUnitPayroll::create([
        'worker_id' => $worker->id,
        'unit_id' => $this->unit->id,
        'project_id' => $this->project->id,
        'agreed_salary' => 10000000,
        'status' => 'berjalan',
        'created_by' => $this->founder->id,
    ]);
    $pay = WorkerSalaryPayment::create([
        'worker_unit_payroll_id' => $payroll->id,
        'payment_date' => now()->toDateString(),
        'amount_gross' => 3000000,
        'loan_deduction' => 500000,
        'amount_paid' => 2500000,
        'payment_method' => 'transfer_bank',
        'created_by' => $this->founder->id,
    ]);
    CashflowTransaction::create([
        'project_id' => $this->project->id,
        'type' => 'keluar',
        'category' => 'upah_pekerja',
        'amount' => 2500000,
        'transaction_date' => now()->toDateString(),
        'description' => 'Gaji Termin 1',
        'reference_type' => WorkerSalaryPayment::class,
        'reference_id' => $pay->id,
        'created_by' => $this->founder->id,
    ]);

    Livewire::actingAs($this->founder)
        ->test(UnitsShow::class, ['id' => $this->unit->id])
        ->call('editPayrollPayment', $pay->id)
        ->set('payroll_amount_gross', 4000000)
        ->call('savePayrollPayment');

    expect((float) $pay->fresh()->amount_gross)->toBe(4000000.0)
        ->and((float) $pay->fresh()->loan_deduction)->toBe(500000.0)
        ->and((float) $pay->fresh()->amount_paid)->toBe(3500000.0);

    // 3. DeleteCashflowTransactionAction recalculates partial commission to 'berjalan'
    $comm = UnitCommission::create([
        'unit_id' => $this->unit->id,
        'project_id' => $this->project->id,
        'seller_name' => 'Agen Reverse R4',
        'percentage' => 4,
        'commission_amount' => 6000000,
        'paid_amount' => 6000000,
        'status' => 'lunas',
        'created_by' => $this->founder->id,
    ]);
    $cp1 = UnitCommissionPayment::create([
        'unit_commission_id' => $comm->id,
        'amount' => 3000000,
        'payment_date' => now()->toDateString(),
        'payment_method' => 'Transfer Bank',
        'created_by' => $this->founder->id,
    ]);
    $cp2 = UnitCommissionPayment::create([
        'unit_commission_id' => $comm->id,
        'amount' => 3000000,
        'payment_date' => now()->toDateString(),
        'payment_method' => 'Transfer Bank',
        'created_by' => $this->founder->id,
    ]);
    $cp2Cf = CashflowTransaction::create([
        'project_id' => $this->project->id,
        'type' => 'keluar',
        'category' => 'operasional',
        'amount' => 3000000,
        'transaction_date' => now()->toDateString(),
        'description' => 'Pelunasan Komisi 2',
        'reference_type' => UnitCommissionPayment::class,
        'reference_id' => $cp2->id,
        'created_by' => $this->founder->id,
    ]);

    app(DeleteCashflowTransactionAction::class)->execute($cp2Cf);

    expect($comm->fresh()->status)->toBe('berjalan')
        ->and((float) $comm->fresh()->paid_amount)->toBe(3000000.0)
        ->and(UnitCommissionPayment::find($cp1->id))->not->toBeNull();

    // 4. UnitRefunds excludes draft and batal units
    $draftUnit = Unit::create([
        'project_id' => $this->project->id,
        'code' => 'R4-DRAFT',
        'category' => 'kavling',
        'type' => 'kavling',
        'land_area' => 100,
        'status' => UnitStatus::DRAFT->value,
        'created_by' => $this->founder->id,
    ]);
    $batalUnit = Unit::create([
        'project_id' => $this->project->id,
        'code' => 'R4-BATAL',
        'category' => 'kavling',
        'type' => 'kavling',
        'land_area' => 100,
        'status' => UnitStatus::BATAL->value,
        'created_by' => $this->founder->id,
    ]);
    $soldUnit = Unit::create([
        'project_id' => $this->project->id,
        'code' => 'R4-SOLD',
        'category' => 'kavling',
        'type' => 'kavling',
        'land_area' => 100,
        'status' => UnitStatus::TERJUAL->value,
        'created_by' => $this->founder->id,
    ]);

    Livewire::actingAs($this->founder)
        ->test(UnitRefundsIndex::class)
        ->set('showModal', true)
        ->assertViewHas('refundableUnits', function ($units) use ($draftUnit, $batalUnit, $soldUnit) {
            $ids = $units->pluck('id')->all();
            return in_array($soldUnit->id, $ids, true)
                && !in_array($draftUnit->id, $ids, true)
                && !in_array($batalUnit->id, $ids, true);
        });
});

// =========================================================================
// H6: Login Rate Limiter (429 after 6 failed attempts)
// =========================================================================

test('H6: login endpoint enforces rate limiting and returns 429 after 6 attempts', function () {
    $email = 'throttle_test_r4@example.com';

    for ($i = 0; $i < 6; $i++) {
        $resp = $this->post('/login', [
            'email' => $email,
            'password' => 'wrong-password',
        ]);
        expect($resp->status())->not->toBe(429);
    }

    $this->post('/login', [
        'email' => $email,
        'password' => 'wrong-password',
    ])->assertStatus(429);
});

// =========================================================================
// M1-M4 & L1: Indexes, UNION ALL Pagination, Validations, Access & QR
// =========================================================================

test('M2: all 8 Round-4 performance indexes exist on MariaDB schema', function () {
    $expected = [
        ['employee_payroll_payments', 'idx_emp_payroll_year_month'],
        ['unit_commission_payments', 'idx_ucp_payment_date'],
        ['company_debt_payments', 'idx_cdp_payment_date'],
        ['receivable_payments', 'idx_rp_payment_date'],
        ['project_payments', 'idx_ppay_payment_date'],
        ['bookings', 'idx_bookings_booking_date'],
        ['manual_invoices', 'idx_mi_status_type'],
        ['manual_invoices', 'idx_mi_invoice_date'],
    ];

    foreach ($expected as [$table, $index]) {
        $exists = DB::table('information_schema.statistics')
            ->whereRaw('table_schema = DATABASE()')
            ->where('table_name', $table)
            ->where('index_name', $index)
            ->exists();
        expect($exists)->toBeTrue("Expected index {$index} on {$table}");
    }
});

test('M3: Payables settled_history paginates across tables via SQL UNION ALL and filters by search', function () {
    $mat = WeeklyMaterialPurchase::create([
        'project_id' => $this->project->id,
        'unit_id' => $this->unit->id,
        'item_name' => 'Pasir Khusus Union',
        'store_name' => 'Toko Union',
        'quantity' => 5,
        'unit_measure' => 'ret',
        'unit_price' => 300000,
        'total_price' => 1500000,
        'purchase_date' => '2026-06-10',
        'paid_at' => '2026-06-11 10:00:00',
        'payment_status' => 'lunas',
        'pengawas_id' => $this->founder->id,
    ]);

    $debt = CompanyDebt::create([
        'project_id' => $this->project->id,
        'creditor_name' => 'Vendor Union',
        'creditor_type' => 'vendor',
        'title' => 'Subkon Drainase Union',
        'amount' => 4000000,
        'paid_amount' => 4000000,
        'debt_date' => '2026-06-12',
        'status' => 'lunas',
        'created_by' => $this->founder->id,
    ]);

    CompanyDebtPayment::create([
        'company_debt_id' => $debt->id,
        'amount' => 4000000,
        'payment_date' => '2026-06-15',
        'payment_method' => 'Transfer Bank',
        'created_by' => $this->founder->id,
    ]);

    Livewire::actingAs($this->founder)
        ->test(PayablesIndex::class)
        ->set('activeTab', 'settled_history')
        ->assertViewHas('settledHistory', fn ($p) => $p->total() === 2 && $p->items()[0]->category_type === 'company_debt')
        ->set('search', 'Pasir Khusus')
        ->assertViewHas('settledHistory', fn ($p) => $p->total() === 1 && $p->items()[0]->id === $mat->id);
});

test('M4: Units Show saveEditUnit and ManualInvoices saveInvoice validate uniqueness and log auto invoice number', function () {
    Unit::create([
        'project_id' => $this->project->id,
        'code' => 'R4-02',
        'category' => 'kavling',
        'type' => 'kavling',
        'land_area' => 100,
        'status' => 'tersedia',
        'created_by' => $this->founder->id,
    ]);

    Livewire::actingAs($this->founder)
        ->test(UnitsShow::class, ['id' => $this->unit->id])
        ->call('openEditUnitModal')
        ->set('edit_unit_code', 'R4-02')
        ->call('saveEditUnit')
        ->assertHasErrors(['edit_unit_code' => 'unique']);

    // Manual invoice auto-number logged + duplicate blocked
    Livewire::actingAs($this->founder)
        ->test(ManualInvoicesIndex::class)
        ->set('invoice_number', '')
        ->set('recipient_name', 'Konsumen Auto Inv')
        ->set('amount', 5000000)
        ->set('type', 'masuk')
        ->set('category', 'operasional')
        ->set('invoice_date', now()->toDateString())
        ->set('payment_method', 'Transfer Bank')
        ->set('status', 'lunas')
        ->call('saveInvoice')
        ->assertHasNoErrors();

    $createdInv = ManualInvoice::where('recipient_name', 'Konsumen Auto Inv')->first();
    expect($createdInv)->not->toBeNull()
        ->and($createdInv->invoice_number)->not->toBeEmpty();

    $invLog = ActivityLog::where('action', 'MANUAL_INVOICE_CREATED')->latest('id')->first();
    expect($invLog->description)->toContain($createdInv->invoice_number);

    Livewire::actingAs($this->founder)
        ->test(ManualInvoicesIndex::class)
        ->set('invoice_number', $createdInv->invoice_number)
        ->set('recipient_name', 'Konsumen Dup Inv')
        ->set('amount', 2000000)
        ->set('type', 'masuk')
        ->set('category', 'operasional')
        ->set('invoice_date', now()->toDateString())
        ->set('payment_method', 'Transfer Bank')
        ->set('status', 'pending')
        ->call('saveInvoice')
        ->assertHasErrors(['invoice_number' => 'unique']);
});

test('M4 & L1: Supervisor accesses Cashflow and receipt PDF, source-linked cashflow amount is protected, and DAR PDF handles invalid month safely', function () {
    $manualCf = CashflowTransaction::create([
        'project_id' => $this->project->id,
        'type' => 'masuk',
        'category' => 'operasional',
        'amount' => 1000000,
        'transaction_date' => now()->toDateString(),
        'description' => 'Manual Cashflow R4',
        'created_by' => $this->founder->id,
    ]);

    $linkedCf = CashflowTransaction::create([
        'project_id' => $this->project->id,
        'type' => 'masuk',
        'category' => 'penjualan_unit',
        'amount' => 5000000,
        'transaction_date' => now()->toDateString(),
        'description' => 'Linked Booking Cashflow R4',
        'reference_type' => Booking::class,
        'reference_id' => 99999,
        'created_by' => $this->founder->id,
    ]);

    // Supervisor can access /cashflow and receipt PDF (L1 QR helper without deprecation)
    $this->actingAs($this->supervisor)
        ->get(route('cashflow.index'))
        ->assertOk();

    $this->actingAs($this->supervisor)
        ->get(route('receipts.cashflow', $manualCf->id))
        ->assertOk();

    // Linked cashflow keeps original amount even if edit_amount changed
    Livewire::actingAs($this->founder)
        ->test(CashflowIndex::class)
        ->call('editTransaction', $linkedCf->id)
        ->set('edit_description', 'Updated Linked Desc')
        ->set('edit_amount', 9999999)
        ->call('updateTransaction');

    expect($linkedCf->fresh()->description)->toBe('Updated Linked Desc')
        ->and((float) $linkedCf->fresh()->amount)->toBe(5000000.0);

    // Manual cashflow CAN update amount
    Livewire::actingAs($this->founder)
        ->test(CashflowIndex::class)
        ->call('editTransaction', $manualCf->id)
        ->set('edit_amount', 2250000)
        ->call('updateTransaction');

    expect((float) $manualCf->fresh()->amount)->toBe(2250000.0);

    // Invalid ?month= on DAR PDF falls back cleanly to current month and returns 200 PDF
    DailyActivityReport::create([
        'user_id' => $this->founder->id,
        'project_id' => $this->project->id,
        'unit_id' => $this->unit->id,
        'report_date' => now()->toDateString(),
        'client_name' => 'Prospek DAR R4',
        'client_phone' => '08123450000',
        'lead_source' => 'whatsapp',
        'interaction_type' => 'chat',
        'lead_stage' => 'prospek_baru',
        'notes' => 'Test fallback bulan invalid',
    ]);

    $this->actingAs($this->founder)
        ->get(route('daily-activity-reports.export-pdf', ['period' => 'month', 'month' => 'not-a-month']))
        ->assertOk();
});

// =========================================================================
// H3 & M5: Currency Input Deferred Mode + Debounced Live Mode & ApexCharts Defer
// =========================================================================

test('H3 & M5: currency-input defaults to deferred $wire.set and debounces .live, and layout defers ApexCharts', function () {
    \Illuminate\Support\Facades\View::share('errors', new \Illuminate\Support\ViewErrorBag());
    $deferredHtml = Blade::render('<x-currency-input model="amount" />');
    expect($deferredHtml)->toContain("\$wire.set('amount', val, false)")
        ->and($deferredHtml)->not->toContain("\$wire.set('amount', val, true)");

    $liveHtml = Blade::render('<x-currency-input model="total_price.live" />');
    expect($liveHtml)->toContain("\$wire.set('total_price', val, false)")
        ->and($liveHtml)->toContain("\$wire.set('total_price', val, true)")
        ->and($liveHtml)->toContain('350');

    $layout = file_get_contents(resource_path('views/components/layouts/app.blade.php'));
    expect($layout)->toContain('<script src="https://cdn.jsdelivr.net/npm/apexcharts" defer></script>');
});
