<?php

use App\Livewire\Bookings\Index as BookingsIndex;
use App\Livewire\Cashflow\Index as CashflowIndex;
use App\Livewire\Dashboard;
use App\Livewire\EmployeeSalaries\Index as EmployeeSalariesIndex;
use App\Livewire\FieldExpenses\Index as FieldExpensesIndex;
use App\Livewire\Installments\Index as InstallmentsIndex;
use App\Livewire\Payables\Index as PayablesIndex;
use App\Livewire\Projects\Show as ProjectsShow;
use App\Livewire\Units\LegacySale;
use App\Models\Booking;
use App\Models\CashflowTransaction;
use App\Models\EmployeePayrollPayment;
use App\Models\EmployeeSalary;
use App\Models\InstallmentPayment;
use App\Models\Project;
use App\Models\Unit;
use App\Models\UnitCommission;
use App\Models\UnitInstallment;
use App\Models\User;
use App\Models\Worker;
use App\Models\WorkerSalaryPayment;
use App\Models\WorkerUnitPayroll;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    foreach (['founder', 'supervisor', 'admin', 'finance', 'marketing', 'pengawas_project'] as $role) {
        Role::findOrCreate($role, 'web');
    }

    $this->founder = User::factory()->create(['name' => 'Founder', 'role' => 'founder', 'is_active' => true]);
    $this->founder->assignRole('founder');

    $this->admin = User::factory()->create(['name' => 'Admin', 'role' => 'admin', 'is_active' => true]);
    $this->admin->assignRole('admin');

    $this->finance = User::factory()->create(['name' => 'Finance', 'role' => 'finance', 'is_active' => true]);
    $this->finance->assignRole('finance');

    $this->marketing = User::factory()->create(['name' => 'Marketing', 'role' => 'marketing', 'is_active' => true]);
    $this->marketing->assignRole('marketing');

    $this->pengawas = User::factory()->create(['name' => 'Pengawas', 'role' => 'pengawas_project', 'is_active' => true]);
    $this->pengawas->assignRole('pengawas_project');

    $this->project = Project::create([
        'name' => 'Audit Round 2 Residence',
        'location' => 'Pekanbaru',
        'standard_land_area' => 120,
        'excess_price_per_sqm' => 500000,
        'base_price' => 150000000,
        'total_project_price' => 1000000000,
        'status' => 'aktif',
        'created_by' => $this->founder->id,
    ]);
});

test('switch-role blocks unauthenticated guests and non-founder privilege escalation while allowing founder round-trip', function () {
    // 1. Guest cannot hijack Founder session
    $this->get(route('switch-role', 'founder'))->assertRedirect(route('login'));
    $this->assertGuest();

    // 2. Non-Founder (Marketing / Admin) cannot escalate to Founder
    $this->actingAs($this->marketing)
        ->get(route('switch-role', 'founder'))
        ->assertStatus(403);

    $this->actingAs($this->admin)
        ->get(route('switch-role', 'founder'))
        ->assertStatus(403);

    // 3. Founder can switch to marketing and switch back to founder cleanly
    $this->actingAs($this->founder)
        ->get(route('switch-role', 'marketing'))
        ->assertRedirect('/dashboard');
    expect(auth()->user()->role)->toBe('marketing');

    $this->get(route('switch-role', 'founder'))
        ->assertRedirect('/dashboard');
    expect(auth()->user()->role)->toBe('founder');
});

test('employee salary slip PDF restricts access to founder, supervisor, finance, or the owning employee', function () {
    $salary = EmployeeSalary::create([
        'user_id' => $this->marketing->id,
        'employee_name' => $this->marketing->name,
        'position' => 'Marketing',
        'basic_salary' => 4000000,
        'allowance' => 500000,
        'net_salary' => 4500000,
        'created_by' => $this->founder->id,
    ]);

    $payment = EmployeePayrollPayment::create([
        'employee_salary_id' => $salary->id,
        'payroll_month' => 5,
        'payroll_year' => 2026,
        'payment_date' => '2026-05-28',
        'basic_salary' => 4000000,
        'allowance' => 500000,
        'net_salary' => 4500000,
        'payment_method' => 'transfer',
        'created_by' => $this->founder->id,
    ]);

    // Owner, Founder, Finance allowed
    $this->actingAs($this->marketing)->get(route('employee-salary.slip-pdf', $payment->uuid))->assertStatus(200);
    $this->actingAs($this->founder)->get(route('employee-salary.slip-pdf', $payment->uuid))->assertStatus(200);
    $this->actingAs($this->finance)->get(route('employee-salary.slip-pdf', $payment->uuid))->assertStatus(200);

    // Other employees (Admin, Pengawas) blocked 403
    $this->actingAs($this->admin)->get(route('employee-salary.slip-pdf', $payment->uuid))->assertStatus(403);
    $this->actingAs($this->pengawas)->get(route('employee-salary.slip-pdf', $payment->uuid))->assertStatus(403);
});

test('verify-unpaid-installments QR verification route is publicly accessible without login', function () {
    $this->assertGuest();
    $this->get(route('verify.unpaid-installments'))->assertStatus(200);
});

test('FieldExpenses editing salary payment preserves loan_deduction in both payment and CashflowTransaction', function () {
    $unit = Unit::create([
        'project_id' => $this->project->id,
        'code' => 'KASBON-01',
        'category' => 'kavling',
        'land_area' => 120,
        'hpp' => 100000000,
        'final_selling_price' => 150000000,
        'status' => 'tersedia',
        'created_by' => $this->founder->id,
    ]);

    $worker = Worker::create(['name' => 'Tukang Andi', 'type' => 'tukang', 'status' => 'active']);
    $payroll = WorkerUnitPayroll::create([
        'worker_id' => $worker->id,
        'project_id' => $this->project->id,
        'unit_id' => $unit->id,
        'agreed_salary' => 10000000,
        'paid_amount' => 2000000,
        'status' => 'berjalan',
        'created_by' => $this->founder->id,
    ]);

    $sp = WorkerSalaryPayment::create([
        'worker_unit_payroll_id' => $payroll->id,
        'amount_gross' => 2000000,
        'loan_deduction' => 500000,
        'amount_paid' => 1500000,
        'payment_date' => '2026-06-01',
        'payment_method' => 'transfer_bank',
        'notes' => 'Termin 1',
        'created_by' => $this->founder->id,
    ]);

    $cf = CashflowTransaction::create([
        'project_id' => $this->project->id,
        'type' => 'keluar',
        'category' => 'upah_tukang',
        'amount' => 1500000,
        'transaction_date' => '2026-06-01',
        'description' => 'Gaji Worker Tukang Andi',
        'reference_type' => WorkerSalaryPayment::class,
        'reference_id' => $sp->id,
        'created_by' => $this->founder->id,
    ]);

    $this->actingAs($this->founder);
    Livewire::test(FieldExpensesIndex::class)
        ->call('openEditModal', 'salary', $sp->id)
        ->set('edit_amount_gross', 2500000)
        ->set('edit_notes', 'Termin 1 revisi')
        ->call('saveEdit')
        ->assertHasNoErrors();

    $sp->refresh();
    $cf->refresh();
    $payroll->refresh();

    // Net paid & Cashflow MUST subtract loan_deduction (2.500.000 - 500.000 = 2.000.000)
    expect((float) $sp->amount_gross)->toBe(2500000.0);
    expect((float) $sp->loan_deduction)->toBe(500000.0);
    expect((float) $sp->amount_paid)->toBe(2000000.0);
    expect((float) $cf->amount)->toBe(2000000.0);
    expect((float) $payroll->paid_amount)->toBe(2500000.0);
});

test('LegacySale records 100% paid once without double counting down_payment + InstallmentPayment', function () {
    $this->actingAs($this->founder);

    Livewire::test(LegacySale::class)
        ->call('openCreateModal')
        ->set('project_id', $this->project->id)
        ->set('code', 'LEG-01')
        ->set('hpp', 100000000)
        ->set('final_selling_price', 150000000)
        ->set('buyer_name', 'Pembeli Historis')
        ->set('buyer_phone', '08123456789')
        ->set('sale_date', '2025-05-01')
        ->call('save')
        ->assertHasNoErrors();

    $unit = Unit::where('code', 'LEG-01')->firstOrFail();
    $installment = $unit->installment()->with('payments')->firstOrFail();

    expect((float) $installment->down_payment)->toBe(0.0);
    expect((float) $installment->payments->sum('amount_paid'))->toBe(150000000.0);
    expect((float) $installment->down_payment + (float) $installment->payments->sum('amount_paid'))->toBe(150000000.0);
    expect((float) $installment->total_paid)->toBe(150000000.0);
    expect((float) $installment->remaining_balance)->toBe(0.0);
});

test('Payables commission KPI subtracts partial paid_amount from unpaid commission total', function () {
    $unit = Unit::create([
        'project_id' => $this->project->id,
        'code' => 'KOM-01',
        'category' => 'kavling',
        'land_area' => 120,
        'hpp' => 100000000,
        'final_selling_price' => 150000000,
        'status' => 'terjual',
        'created_by' => $this->founder->id,
    ]);

    UnitCommission::create([
        'project_id' => $this->project->id,
        'unit_id' => $unit->id,
        'seller_name' => 'Agen Mitra',
        'commission_amount' => 10000000,
        'paid_amount' => 6000000,
        'status' => 'belum_dibayar',
        'created_by' => $this->founder->id,
    ]);

    $this->actingAs($this->founder);
    Livewire::test(PayablesIndex::class)
        ->assertViewHas('totalUnpaidCommissions', 4000000.0);
});

test('deleting cashflow from CashflowIndex or ProjectsShow cascades cleanly to InstallmentPayment and WorkerSalaryPayment', function () {
    $unit = Unit::create([
        'project_id' => $this->project->id,
        'code' => 'CASC-01',
        'category' => 'kavling',
        'land_area' => 120,
        'hpp' => 100000000,
        'final_selling_price' => 100000000,
        'status' => 'terjual',
        'created_by' => $this->founder->id,
    ]);

    // 1. InstallmentPayment cascade via Cashflow\Index
    $inst = UnitInstallment::create([
        'unit_id' => $unit->id,
        'total_price' => 100000000,
        'down_payment' => 50000000,
        'installment_count' => 1,
        'installment_amount' => 50000000,
        'start_date' => '2026-06-01',
        'status' => 'lunas',
    ]);

    $instPay = InstallmentPayment::create([
        'unit_installment_id' => $inst->id,
        'amount_paid' => 50000000,
        'payment_date' => '2026-06-05',
        'payment_method' => 'Transfer Bank',
        'created_by' => $this->founder->id,
    ]);

    $cfInst = CashflowTransaction::create([
        'project_id' => $this->project->id,
        'type' => 'masuk',
        'category' => 'pembayaran_cicilan_pembeli',
        'amount' => 50000000,
        'transaction_date' => '2026-06-05',
        'description' => 'Cicilan Unit CASC-01',
        'reference_type' => InstallmentPayment::class,
        'reference_id' => $instPay->id,
        'created_by' => $this->founder->id,
    ]);

    $this->actingAs($this->founder);
    Livewire::test(CashflowIndex::class)->call('deleteTransaction', $cfInst->id);

    expect(InstallmentPayment::find($instPay->id))->toBeNull();
    expect($inst->fresh()->status)->toBe('berjalan');

    // 2. WorkerSalaryPayment cascade via Projects\Show (Tab Arus Kas Proyek)
    $worker = Worker::create(['name' => 'Mandor Budi', 'type' => 'mandor', 'status' => 'active']);
    $payroll = WorkerUnitPayroll::create([
        'worker_id' => $worker->id,
        'project_id' => $this->project->id,
        'unit_id' => $unit->id,
        'agreed_salary' => 5000000,
        'paid_amount' => 5000000,
        'status' => 'lunas',
        'created_by' => $this->founder->id,
    ]);

    $sp = WorkerSalaryPayment::create([
        'worker_unit_payroll_id' => $payroll->id,
        'amount_gross' => 5000000,
        'loan_deduction' => 0,
        'amount_paid' => 5000000,
        'payment_date' => '2026-06-06',
        'payment_method' => 'cash',
        'created_by' => $this->founder->id,
    ]);

    $cfSp = CashflowTransaction::create([
        'project_id' => $this->project->id,
        'type' => 'keluar',
        'category' => 'upah_tukang',
        'amount' => 5000000,
        'transaction_date' => '2026-06-06',
        'description' => 'Gaji Mandor Budi',
        'reference_type' => WorkerSalaryPayment::class,
        'reference_id' => $sp->id,
        'created_by' => $this->founder->id,
    ]);

    Livewire::test(ProjectsShow::class, ['id' => $this->project->id])
        ->call('deleteTransaction', $cfSp->id);

    expect(WorkerSalaryPayment::find($sp->id))->toBeNull();
    expect((float) $payroll->fresh()->paid_amount)->toBe(0.0);
    expect($payroll->fresh()->status)->toBe('berjalan');
});

test('EmployeeSalaries links CashflowTransaction reference_id and blocks duplicate month-year payroll', function () {
    $salary = EmployeeSalary::create([
        'user_id' => $this->finance->id,
        'employee_name' => $this->finance->name,
        'position' => 'Finance',
        'basic_salary' => 5000000,
        'allowance' => 1000000,
        'net_salary' => 6000000,
        'created_by' => $this->founder->id,
    ]);

    $this->actingAs($this->founder);
    Livewire::test(EmployeeSalariesIndex::class)
        ->call('openPaymentModal', $salary->id)
        ->set('payroll_month', 7)
        ->set('payroll_year', 2026)
        ->set('payment_date', '2026-07-28')
        ->call('processPayment')
        ->assertHasNoErrors();

    $payment = EmployeePayrollPayment::where('employee_salary_id', $salary->id)->firstOrFail();
    $cf = CashflowTransaction::findOrFail($payment->cashflow_transaction_id);

    expect($cf->reference_type)->toBe(EmployeePayrollPayment::class);
    expect((int) $cf->reference_id)->toBe($payment->id);

    // Second attempt for the same month & year must be blocked
    Livewire::test(EmployeeSalariesIndex::class)
        ->call('openPaymentModal', $salary->id)
        ->set('payroll_month', 7)
        ->set('payroll_year', 2026)
        ->set('payment_date', '2026-07-29')
        ->call('processPayment');

    expect(EmployeePayrollPayment::where('employee_salary_id', $salary->id)->count())->toBe(1);
    expect(CashflowTransaction::where('reference_type', EmployeePayrollPayment::class)->count())->toBe(1);
});

test('Bookings approveDp is idempotent and does not duplicate CashflowTransaction on double invocation', function () {
    $unit = Unit::create([
        'project_id' => $this->project->id,
        'code' => 'IDEMP-01',
        'category' => 'kavling',
        'land_area' => 120,
        'hpp' => 100000000,
        'final_selling_price' => 150000000,
        'status' => 'booked',
        'created_by' => $this->founder->id,
    ]);

    $booking = Booking::create([
        'project_id' => $this->project->id,
        'unit_id' => $unit->id,
        'buyer_name' => 'Pembeli Idempoten',
        'buyer_phone' => '081211112222',
        'booking_amount' => 5000000,
        'dp_amount' => 15000000,
        'booking_date' => '2026-07-01',
        'status' => 'active',
        'created_by' => $this->founder->id,
    ]);

    $this->actingAs($this->finance);
    Livewire::test(BookingsIndex::class)
        ->call('approveDp', $booking->id)
        ->call('approveDp', $booking->id);

    expect($booking->fresh()->status)->toBe('converted');
    expect(CashflowTransaction::where('reference_type', Booking::class)->where('reference_id', $booking->id)->count())->toBe(1);
});

test('Admin and Pengawas dashboards do not link to forbidden external-projects route', function () {
    $this->actingAs($this->admin);
    Livewire::test(Dashboard::class)
        ->assertDontSee(route('external-projects.index'))
        ->assertSee(route('unit-refunds.index'));

    $this->actingAs($this->pengawas);
    Livewire::test(Dashboard::class)
        ->assertDontSee(route('external-projects.index'));
});

test('Installments land_payments tab scopes queries cleanly without hydrating unit installments', function () {
    $this->actingAs($this->founder);

    DB::flushQueryLog();
    DB::enableQueryLog();

    Livewire::test(InstallmentsIndex::class, ['activeTab' => 'land_payments'])
        ->assertStatus(200);

    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    expect(count($queries))->toBeLessThan(12);
});

