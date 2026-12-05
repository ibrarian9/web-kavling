<?php

use App\Http\Controllers\PaymentReceiptController;
use App\Livewire\Cashflow\Index as CashflowIndex;
use App\Livewire\Payables\Index as PayablesIndex;
use App\Models\CashflowTransaction;
use App\Models\CompanyDebt;
use App\Models\CompanyDebtPayment;
use App\Models\CompanyReceivable;
use App\Models\EmployeePayrollPayment;
use App\Models\EmployeeSalary;
use App\Models\ExternalProject;
use App\Models\ExternalProjectMaterial;
use App\Models\ExternalProjectWorkerWage;
use App\Models\Project;
use App\Models\ReceivablePayment;
use App\Models\Unit;
use App\Models\UnitCommission;
use App\Models\UnitCommissionPayment;
use App\Models\User;
use App\Models\WeeklyMaterialPurchase;
use App\Models\Worker;
use App\Models\WorkerSalaryPayment;
use App\Models\WorkerUnitPayroll;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    foreach (['founder', 'admin', 'supervisor', 'finance', 'marketing', 'pengawas_project'] as $role) {
        Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
    }

    $this->founder = User::create([
        'name' => 'Marwansyah Founder',
        'email' => 'founder_receipt_test@example.com',
        'password' => bcrypt('password'),
        'role' => 'founder',
        'is_active' => true,
    ]);
    $this->founder->assignRole('founder');

    $this->finance = User::create([
        'name' => 'Finance Staff',
        'email' => 'finance_receipt_test@example.com',
        'password' => bcrypt('password'),
        'role' => 'finance',
        'is_active' => true,
    ]);
    $this->finance->assignRole('finance');

    $this->marketing = User::create([
        'name' => 'Marketing Agent',
        'email' => 'marketing_receipt_test@example.com',
        'password' => bcrypt('password'),
        'role' => 'marketing',
        'is_active' => true,
    ]);
    $this->marketing->assignRole('marketing');

    $this->project = Project::create([
        'name' => 'Proyek Resi Terpadu',
        'location' => 'Pekanbaru',
        'standard_land_area' => 100,
        'excess_price_per_sqm' => 500000,
        'base_price' => 150000000,
        'status' => 'aktif',
        'created_by' => $this->founder->id,
    ]);

    $this->unit = Unit::create([
        'project_id' => $this->project->id,
        'code' => 'R-01',
        'type' => 'rumah',
        'category' => 'rumah',
        'land_area' => 100,
        'hpp' => 120000000,
        'final_selling_price' => 200000000,
        'status' => 'terjual',
        'created_by' => $this->founder->id,
    ]);
});

test('all new payment receipt pdfs stream cleanly and support signed public qr verification', function () {
    // 1. Unit Commission Payment
    $commission = UnitCommission::create([
        'project_id' => $this->project->id,
        'unit_id' => $this->unit->id,
        'marketing_id' => $this->marketing->id,
        'seller_name' => 'Marketing Agent',
        'seller_phone' => '081200001111',
        'percentage' => 2.5,
        'commission_amount' => 5000000,
        'paid_amount' => 2000000,
        'status' => 'berjalan',
        'created_by' => $this->founder->id,
    ]);
    $commPay = UnitCommissionPayment::create([
        'unit_commission_id' => $commission->id,
        'payment_date' => '2026-12-01',
        'amount' => 2000000,
        'payment_method' => 'Transfer Bank',
        'notes' => 'Cicilan komisi tahap 1',
        'created_by' => $this->finance->id,
    ]);

    // 2. Company Debt Payment
    $debt = CompanyDebt::create([
        'creditor_type' => 'subkon',
        'creditor_name' => 'CV Bangun Jaya',
        'creditor_phone' => '081355556666',
        'project_id' => $this->project->id,
        'title' => 'Borongan Cor Jalan Blok A',
        'amount' => 25000000,
        'paid_amount' => 10000000,
        'debt_date' => '2026-11-20',
        'status' => 'belum_lunas',
        'created_by' => $this->founder->id,
    ]);
    $debtPay = CompanyDebtPayment::create([
        'company_debt_id' => $debt->id,
        'payment_date' => '2026-12-02',
        'amount' => 10000000,
        'payment_method' => 'Transfer Bank',
        'notes' => 'Termin 1 cor jalan',
        'created_by' => $this->finance->id,
    ]);

    // 3 & 4. Company Receivable & Receivable Payment
    $receivable = CompanyReceivable::create([
        'debtor_type' => 'worker',
        'debtor_name' => 'Pak Mandor Budi',
        'amount' => 3000000,
        'paid_amount' => 1000000,
        'loan_date' => '2026-11-25',
        'status' => 'belum_lunas',
        'notes' => 'Kasbon darurat',
        'created_by' => $this->finance->id,
    ]);
    $recPay = ReceivablePayment::create([
        'company_receivable_id' => $receivable->id,
        'payment_date' => '2026-12-03',
        'amount' => 1000000,
        'payment_method' => 'Cash / Tunai',
        'notes' => 'Cicilan kasbon 1',
        'created_by' => $this->finance->id,
    ]);

    // 5 & 6. External Project Worker Wage & Material
    $extProj = ExternalProject::create([
        'name' => 'Renovasi Ruko Sudirman',
        'client_name' => 'Bpk. Anton',
        'location' => 'Pekanbaru',
        'contract_value' => 80000000,
        'status' => 'aktif',
        'created_by' => $this->founder->id,
    ]);
    $extWage = ExternalProjectWorkerWage::create([
        'external_project_id' => $extProj->id,
        'worker_name' => 'Tukang Hendra',
        'role_type' => 'tukang',
        'wage_type' => 'mingguan',
        'amount' => 1500000,
        'payment_date' => '2026-12-04',
        'notes' => 'Upah minggu pertama',
        'created_by' => $this->founder->id,
    ]);
    $extMat = ExternalProjectMaterial::create([
        'external_project_id' => $extProj->id,
        'item_name' => 'Semen Padang 50kg',
        'supplier' => 'TB Makmur',
        'quantity' => 20,
        'unit' => 'sak',
        'unit_price' => 65000,
        'total_price' => 1300000,
        'purchase_date' => '2026-12-04',
        'created_by' => $this->founder->id,
    ]);

    // 7. Cashflow Manual Transaction
    $cashflow = CashflowTransaction::create([
        'project_id' => $this->project->id,
        'type' => 'keluar',
        'category' => 'operasional',
        'amount' => 750000,
        'transaction_date' => '2026-12-05',
        'description' => 'Pembayaran Listrik & Air Kantor Pemasaran',
        'created_by' => $this->finance->id,
    ]);

    $cases = [
        ['route' => 'receipts.commission-payment', 'type' => 'commission-payment', 'id' => $commPay->id, 'see' => 'RESI PEMBAYARAN KOMISI', 'party' => 'Marketing Agent'],
        ['route' => 'receipts.company-debt-payment', 'type' => 'company-debt-payment', 'id' => $debtPay->id, 'see' => 'RESI PEMBAYARAN UTANG', 'party' => 'CV Bangun Jaya'],
        ['route' => 'receipts.company-receivable', 'type' => 'company-receivable', 'id' => $receivable->id, 'see' => 'BUKTI PENCAIRAN KASBON', 'party' => 'Pak Mandor Budi'],
        ['route' => 'receipts.receivable-payment', 'type' => 'receivable-payment', 'id' => $recPay->id, 'see' => 'KWITANSI PENGEMBALIAN KASBON', 'party' => 'Pak Mandor Budi'],
        ['route' => 'receipts.external-wage', 'type' => 'external-wage', 'id' => $extWage->id, 'see' => 'RESI UPAH TUKANG PROYEK LUAR', 'party' => 'Tukang Hendra'],
        ['route' => 'receipts.external-material', 'type' => 'external-material', 'id' => $extMat->id, 'see' => 'NOTA BELANJA PROYEK LUAR', 'party' => 'TB Makmur'],
        ['route' => 'receipts.cashflow', 'type' => 'cashflow', 'id' => $cashflow->id, 'see' => 'BUKTI KAS KELUAR (BKK)', 'party' => 'Operasional'],
    ];

    foreach ($cases as $c) {
        // Founder can download PDF
        $this->actingAs($this->founder)
            ->get(route($c['route'], $c['id']))
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/pdf');

        // Guest QR verification with valid token returns 200
        $token = PaymentReceiptController::verificationToken($c['type'], $c['id']);
        $this->get(route('verify.payment-receipt', ['type' => $c['type'], 'id' => $c['id'], 't' => $token]))
            ->assertStatus(200)
            ->assertSee($c['see'])
            ->assertSee($c['party'])
            ->assertSee('TERVERIFIKASI SAH');

        // Guest QR verification with invalid token returns 404
        $this->get(route('verify.payment-receipt', ['type' => $c['type'], 'id' => $c['id'], 't' => 'invalidtoken']))
            ->assertStatus(404);
    }

    // Marketing can access own commission receipt, but forbidden on debt/cashflow/external project
    $this->actingAs($this->marketing)
        ->get(route('receipts.commission-payment', $commPay->id))
        ->assertStatus(200);

    $this->actingAs($this->marketing)
        ->get(route('receipts.company-debt-payment', $debtPay->id))
        ->assertStatus(403);

    $this->actingAs($this->marketing)
        ->get(route('receipts.cashflow', $cashflow->id))
        ->assertStatus(403);

    // Finance forbidden on External Project receipts (Founder only)
    $this->actingAs($this->finance)
        ->get(route('receipts.external-wage', $extWage->id))
        ->assertStatus(403);
});

test('employee salary slip pdf includes qr code and public verification page works without login', function () {
    $salary = EmployeeSalary::create([
        'user_id' => $this->finance->id,
        'employee_name' => 'Ibu Wan Rahmah',
        'employee_type' => 'staf',
        'position' => 'Chief Finance',
        'basic_salary' => 5000000,
        'allowance' => 1000000,
        'is_active' => true,
        'created_by' => $this->founder->id,
    ]);

    $payment = EmployeePayrollPayment::create([
        'uuid' => (string) Str::uuid(),
        'employee_salary_id' => $salary->id,
        'payroll_month' => 12,
        'payroll_year' => 2026,
        'payment_date' => '2026-12-05',
        'basic_salary' => 5000000,
        'allowance' => 1000000,
        'bonus' => 500000,
        'deductions' => 0,
        'net_salary' => 6500000,
        'payment_method' => 'transfer',
        'created_by' => $this->founder->id,
    ]);

    $this->actingAs($this->founder)
        ->get(route('employee-salary.slip-pdf', $payment->uuid))
        ->assertStatus(200)
        ->assertHeader('content-type', 'application/pdf');

    $this->get(route('verify.employee-salary', $payment->uuid))
        ->assertStatus(200)
        ->assertSee('SLIP GAJI KARYAWAN TERVERIFIKASI SAH')
        ->assertSee('Ibu Wan Rahmah')
        ->assertSee('6.500.000');
});

test('payables settled history and cashflow index display pdf receipt actions', function () {
    $worker = Worker::create([
        'name' => 'Tukang Slamet',
        'type' => 'tukang',
        'phone' => '08123456789',
        'created_by' => $this->founder->id,
    ]);

    $payroll = WorkerUnitPayroll::create([
        'project_id' => $this->project->id,
        'unit_id' => $this->unit->id,
        'worker_id' => $worker->id,
        'agreed_salary' => 5000000,
        'paid_amount' => 2500000,
        'status' => 'berjalan',
        'payment_frequency' => 'mingguan',
        'created_by' => $this->founder->id,
    ]);

    $salaryPay = WorkerSalaryPayment::create([
        'uuid' => (string) Str::uuid(),
        'worker_unit_payroll_id' => $payroll->id,
        'amount_paid' => 2500000,
        'payment_date' => '2026-12-05',
        'payment_method' => 'transfer',
        'created_by' => $this->founder->id,
    ]);

    $mat = WeeklyMaterialPurchase::create([
        'project_id' => $this->project->id,
        'unit_id' => $this->unit->id,
        'pengawas_id' => $this->founder->id,
        'item_name' => 'Cat Tembok Dulux',
        'store_name' => 'Toko Warna Indah',
        'quantity' => 5,
        'unit_measure' => 'kaleng',
        'unit_price' => 200000,
        'total_price' => 1000000,
        'purchase_date' => '2026-12-05',
        'payment_status' => 'lunas',
        'paid_at' => '2026-12-05',
        'created_by' => $this->founder->id,
    ]);

    $trx = CashflowTransaction::create([
        'project_id' => $this->project->id,
        'type' => 'keluar',
        'category' => 'operasional',
        'amount' => 500000,
        'transaction_date' => now()->toDateString(),
        'description' => 'Biaya Operasional Lapangan',
        'created_by' => $this->founder->id,
    ]);

    // Payables Settled History displays Resi PDF links for worker payment & material purchase
    Livewire::actingAs($this->founder)
        ->test(PayablesIndex::class)
        ->set('activeTab', 'settled_history')
        ->assertSee('Resi PDF')
        ->assertSee(route('payroll.receipt', $salaryPay->uuid))
        ->assertSee(route('material-purchases.receipt', $mat->id));

    // Cashflow Index displays PDF receipt action for cashflow transaction
    Livewire::actingAs($this->founder)
        ->test(CashflowIndex::class)
        ->assertSee(route('receipts.cashflow', $trx->id));
});

test('installments detail modal does not trigger lazy loading violation on re-render', function () {
    $installment = \App\Models\UnitInstallment::create([
        'unit_id' => $this->unit->id,
        'total_price' => 200000000,
        'down_payment' => 20000000,
        'installment_count' => 12,
        'installment_amount' => 15000000,
        'start_date' => '2026-01-01',
        'status' => 'berjalan',
        'created_by' => $this->founder->id,
    ]);

    $payment = \App\Models\InstallmentPayment::create([
        'uuid' => (string) Str::uuid(),
        'unit_installment_id' => $installment->id,
        'payment_date' => '2026-12-05',
        'amount_paid' => 15000000,
        'payment_method' => 'Transfer Bank',
        'notes' => 'Cicilan bulan Desember',
        'created_by' => $this->finance->id,
    ]);

    Livewire::actingAs($this->founder)
        ->test(\App\Livewire\Installments\Index::class)
        ->call('openDetailModal', $installment->id)
        ->assertSee('Finance Staff')
        // Trigger a second Livewire round-trip while modal stays open (re-hydrates model property)
        ->call('openViewerModal', 'pdf', route('installment.invoice', $payment->uuid), 'Invoice Setoran')
        ->assertSet('showViewerModal', true)
        ->assertSee('Finance Staff');
});
