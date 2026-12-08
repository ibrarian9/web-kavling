<?php

use App\Enums\UnitStatus;
use App\Livewire\Cashflow\Index as CashflowIndex;
use App\Livewire\FieldExpenses\Index as FieldExpensesIndex;
use App\Livewire\GlobalSearch;
use App\Livewire\Proposals\Index as ProposalsIndex;
use App\Livewire\UnitRefunds\Index as UnitRefundsIndex;
use App\Models\Booking;
use App\Models\CashflowTransaction;
use App\Models\DailyActivityReport;
use App\Models\EmployeePayrollPayment;
use App\Models\EmployeeSalary;
use App\Models\ManualInvoice;
use App\Models\OfferLetter;
use App\Models\OfficialDocument;
use App\Models\PriceProposal;
use App\Models\Project;
use App\Models\Unit;
use App\Models\UnitInstallment;
use App\Models\User;
use App\Models\WeeklyMaterialPurchase;
use App\Models\Worker;
use App\Models\WorkerAssignment;
use App\Models\WorkerSalaryPayment;
use App\Models\WorkerUnitPayroll;
use App\Services\LetterNumberService;
use App\Services\OrphanCashflowAuditor;
use App\Support\QrCodeHelper;
use App\Support\VerificationToken;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach (['founder', 'supervisor', 'admin', 'finance', 'marketing', 'pengawas_project'] as $r) {
        Role::findOrCreate($r, 'web');
    }

    $this->founder = User::create([
        'name' => 'Founder R3',
        'email' => 'founder_r3@example.com',
        'password' => bcrypt('password'),
        'role' => 'founder',
        'phone' => '08111111111',
        'is_active' => true,
    ]);
    $this->founder->assignRole('founder');

    $this->pengawas = User::create([
        'name' => 'Pengawas R3',
        'email' => 'pengawas_r3@example.com',
        'password' => bcrypt('password'),
        'role' => 'pengawas_project',
        'phone' => '08222222222',
        'is_active' => true,
    ]);
    $this->pengawas->assignRole('pengawas_project');

    $this->marketing = User::create([
        'name' => 'Marketing R3',
        'email' => 'marketing_r3@example.com',
        'password' => bcrypt('password'),
        'role' => 'marketing',
        'phone' => '08333333333',
        'is_active' => true,
    ]);
    $this->marketing->assignRole('marketing');

    $this->projectA = Project::create([
        'name' => 'Proyek Alpha R3',
        'location' => 'Pekanbaru',
        'land_purchase_price' => 500000000,
        'standard_land_area' => 100,
        'excess_price_per_sqm' => 1000000,
        'base_price' => 150000000,
        'total_project_price' => 500000000,
        'status' => 'aktif',
        'created_by' => $this->founder->id,
    ]);

    $this->projectB = Project::create([
        'name' => 'Proyek Secret Beta R3',
        'location' => 'Kampar',
        'land_purchase_price' => 500000000,
        'standard_land_area' => 100,
        'excess_price_per_sqm' => 1000000,
        'base_price' => 150000000,
        'total_project_price' => 500000000,
        'status' => 'aktif',
        'created_by' => $this->founder->id,
    ]);

    $this->unitA1 = Unit::create([
        'project_id' => $this->projectA->id,
        'code' => 'A-1',
        'category' => 'kavling',
        'type' => 'Kavling',
        'land_area' => 100,
        'hpp' => 100000000,
        'final_selling_price' => 150000000,
        'status' => 'tersedia',
        'created_by' => $this->founder->id,
    ]);

    $this->unitA10 = Unit::create([
        'project_id' => $this->projectA->id,
        'code' => 'A-10',
        'category' => 'kavling',
        'type' => 'Kavling',
        'land_area' => 100,
        'hpp' => 100000000,
        'final_selling_price' => 150000000,
        'status' => 'tersedia',
        'created_by' => $this->founder->id,
    ]);
});

test('C1: all integer-ID and parameterless public verify routes require valid HMAC token', function () {
    $booking = Booking::create([
        'project_id' => $this->projectA->id,
        'unit_id' => $this->unitA1->id,
        'buyer_name' => 'Pembeli Rahasia',
        'buyer_phone' => '081234567890',
        'booking_type' => 'unit',
        'booking_amount' => 5000000,
        'booking_date' => now()->toDateString(),
        'status' => 'active',
        'created_by' => $this->founder->id,
    ]);

    $proposal = PriceProposal::create([
        'unit_id' => $this->unitA1->id,
        'hpp_price' => 100000000,
        'proposed_price' => 150000000,
        'margin' => 50000000,
        'proposed_by' => $this->founder->id,
        'status' => 'disetujui',
    ]);

    $doc = OfficialDocument::create([
        'unit_id' => $this->unitA1->id,
        'price_proposal_id' => $proposal->id,
        'document_number' => '001/SPP/APA/XII/2026',
        'buyer_name' => 'Pembeli Rahasia',
        'buyer_contact' => '081234567890',
        'buyer_address' => 'Jl. Rahasia',
        'issued_by' => $this->founder->id,
        'issued_at' => now(),
    ]);

    $installment = UnitInstallment::create([
        'unit_id' => $this->unitA1->id,
        'official_document_id' => $doc->id,
        'total_price' => 150000000,
        'down_payment' => 20000000,
        'installment_count' => 12,
        'installment_amount' => 10833333,
        'start_date' => now()->toDateString(),
        'status' => 'berjalan',
    ]);

    $material = WeeklyMaterialPurchase::create([
        'project_id' => $this->projectA->id,
        'unit_id' => $this->unitA1->id,
        'pengawas_id' => $this->pengawas->id,
        'purchase_date' => now()->toDateString(),
        'item_name' => 'Semen Audit R3',
        'quantity' => 5,
        'unit_measure' => 'sak',
        'unit_price' => 65000,
        'total_price' => 325000,
        'payment_status' => 'lunas',
    ]);

    $worker = Worker::create(['name' => 'Tukang R3', 'type' => 'tukang', 'status' => 'active']);
    $payroll = WorkerUnitPayroll::create([
        'worker_id' => $worker->id,
        'project_id' => $this->projectA->id,
        'unit_id' => $this->unitA1->id,
        'agreed_salary' => 5000000,
        'paid_amount' => 0,
        'payment_frequency' => 'fleksibel',
        'status' => 'berjalan',
        'created_by' => $this->founder->id,
    ]);

    $signedRoutes = [
        ['verify.receipt', ['id' => $booking->id], 'booking-receipt', $booking->id],
        ['verify.document', ['id' => $doc->id], 'official-document', $doc->id],
        ['verify.spjb', ['id' => $doc->id], 'spjb', $doc->id],
        ['verify.installment-statement', ['id' => $installment->id], 'installment-statement', $installment->id],
        ['verify.material-purchase', ['id' => $material->id], 'material-purchase', $material->id],
        ['verify.unit-expenses', ['id' => $this->unitA1->id], 'unit-expenses', $this->unitA1->id],
        ['verify.worker-spk', ['id' => $payroll->id], 'worker-spk', $payroll->id],
        ['verify.project-land-payments', ['id' => $this->projectA->id], 'project-land-payments', $this->projectA->id],
        ['verify.project-sales-profit', ['id' => $this->projectA->id], 'project-sales-profit', $this->projectA->id],
    ];

    foreach ($signedRoutes as [$routeName, $params, $scope, $identifier]) {
        // Missing token -> 404
        $this->get(route($routeName, $params))->assertStatus(404);
        // Tampered token -> 404
        $this->get(route($routeName, array_merge($params, ['t' => 'badtoken12345678'])))->assertStatus(404);
        // Valid signed token -> 200
        $token = VerificationToken::make($scope, $identifier);
        $this->get(route($routeName, array_merge($params, ['t' => $token])))->assertStatus(200);
    }

    // Cashflow route with tampered filter fails verification
    $globalToken = VerificationToken::make('cashflow', VerificationToken::cashflowIdentifier('global', null, null, null));
    $this->get(route('verify.cashflow', ['view_mode' => 'global']))->assertStatus(404);
    $this->get(route('verify.cashflow', ['view_mode' => 'project', 'project_id' => $this->projectA->id, 't' => $globalToken]))->assertStatus(404);
    $this->get(route('verify.cashflow', ['view_mode' => 'global', 't' => $globalToken]))->assertStatus(200);
});

test('C2: GlobalSearch enforces role scoping for pengawas_project and marketing', function () {
    WorkerAssignment::create([
        'project_id' => $this->projectA->id,
        'user_id' => $this->pengawas->id,
        'status' => 'active',
        'assigned_by' => $this->founder->id,
    ]);

    Booking::create([
        'project_id' => $this->projectA->id,
        'unit_id' => $this->unitA1->id,
        'buyer_name' => 'Rahasia Pembeli Alpha',
        'buyer_phone' => '08123456',
        'booking_type' => 'unit',
        'booking_amount' => 1000000,
        'booking_date' => now()->toDateString(),
        'status' => 'active',
        'created_by' => $this->founder->id,
    ]);

    Worker::create(['name' => 'Rahasia Tukang Spesial', 'type' => 'tukang', 'status' => 'active']);

    // Pengawas only sees assigned Project A, never unassigned Project B or buyer bookings
    Livewire::actingAs($this->pengawas)
        ->test(GlobalSearch::class)
        ->set('isOpen', true)
        ->set('query', 'Secret Beta')
        ->assertDontSee('Proyek Secret Beta R3');

    Livewire::actingAs($this->pengawas)
        ->test(GlobalSearch::class)
        ->set('isOpen', true)
        ->set('query', 'Rahasia Pembeli')
        ->assertDontSee('Rahasia Pembeli Alpha');

    // Marketing never sees Worker directory in GlobalSearch
    Livewire::actingAs($this->marketing)
        ->test(GlobalSearch::class)
        ->set('isOpen', true)
        ->set('query', 'Rahasia Tukang')
        ->assertDontSee('Rahasia Tukang Spesial');
});

test('C3: unique constraints prevent duplicate employee payroll periods, unit codes, and offer letters', function () {
    $salary = EmployeeSalary::create([
        'user_id' => $this->marketing->id,
        'employee_name' => $this->marketing->name,
        'employee_type' => 'staff',
        'position' => 'Marketing',
        'basic_salary' => 5000000,
        'allowance' => 0,
        'bonus' => 0,
        'deductions' => 0,
        'net_salary' => 5000000,
        'created_by' => $this->founder->id,
    ]);

    EmployeePayrollPayment::create([
        'employee_salary_id' => $salary->id,
        'payroll_month' => 9,
        'payroll_year' => 2026,
        'basic_salary' => 5000000,
        'allowance' => 0,
        'bonus' => 0,
        'deductions' => 0,
        'net_salary' => 5000000,
        'payment_date' => '2026-09-25',
        'payment_method' => 'Transfer Bank',
        'created_by' => $this->founder->id,
    ]);

    expect(fn () => EmployeePayrollPayment::create([
        'employee_salary_id' => $salary->id,
        'payroll_month' => 9,
        'payroll_year' => 2026,
        'basic_salary' => 5000000,
        'allowance' => 0,
        'bonus' => 0,
        'deductions' => 0,
        'net_salary' => 5000000,
        'payment_date' => '2026-09-25',
        'payment_method' => 'Transfer Bank',
        'created_by' => $this->founder->id,
    ]))->toThrow(QueryException::class);

    expect(fn () => Unit::create([
        'project_id' => $this->projectA->id,
        'code' => 'A-1',
        'category' => 'kavling',
        'type' => 'Kavling',
        'land_area' => 100,
        'hpp' => 100000000,
        'status' => 'tersedia',
        'created_by' => $this->founder->id,
    ]))->toThrow(QueryException::class);

    OfferLetter::create([
        'letter_number' => '999/SPH/APA/XII/2026',
        'document_title' => 'PENAWARAN HARGA',
        'category' => 'Kavling',
        'letter_city' => 'Pekanbaru',
        'letter_date' => '2026-12-08',
        'subject' => 'Penawaran 1',
        'recipient_name' => 'Budi',
        'opening_paragraph' => 'Pembuka',
        'closing_paragraph' => 'Penutup',
        'total_amount' => 100000000,
        'signer_name' => 'Founder',
        'signer_position' => 'Direktur',
        'created_by' => $this->founder->id,
    ]);

    expect(fn () => OfferLetter::create([
        'letter_number' => '999/SPH/APA/XII/2026',
        'document_title' => 'PENAWARAN HARGA',
        'category' => 'Kavling',
        'letter_city' => 'Pekanbaru',
        'letter_date' => '2026-12-08',
        'subject' => 'Penawaran 2',
        'recipient_name' => 'Budi 2',
        'opening_paragraph' => 'Pembuka',
        'closing_paragraph' => 'Penutup',
        'total_amount' => 100000000,
        'signer_name' => 'Founder',
        'signer_position' => 'Direktur',
        'created_by' => $this->founder->id,
    ]))->toThrow(QueryException::class);
});

test('H1: fixed column names render accurately in unit expenses, manual invoice log, and daily activity PDF', function () {
    $mat = WeeklyMaterialPurchase::create([
        'project_id' => $this->projectA->id,
        'unit_id' => $this->unitA1->id,
        'pengawas_id' => $this->pengawas->id,
        'purchase_date' => now()->toDateString(),
        'item_name' => 'Bata Merah',
        'quantity' => 100,
        'unit_measure' => 'buah',
        'unit_price' => 1200,
        'total_price' => 120000,
        'payment_status' => 'lunas',
    ]);

    $this->actingAs($this->founder)
        ->get(route('units.expenses-pdf', $this->unitA1->id))
        ->assertStatus(200)
        ->assertHeader('content-type', 'application/pdf');

    $invoice = ManualInvoice::create([
        'invoice_number' => 'INV-R3-001',
        'project_id' => $this->projectA->id,
        'unit_id' => $this->unitA1->id,
        'recipient_name' => 'PT Mitra Bangun',
        'invoice_date' => now()->toDateString(),
        'title' => 'Pembayaran DP',
        'amount' => 10000000,
        'payment_method' => 'Transfer Bank',
        'type' => 'masuk',
        'status' => 'lunas',
        'created_by' => $this->founder->id,
    ]);

    $this->actingAs($this->founder)
        ->get(route('manual-invoices.pdf', $invoice->uuid))
        ->assertStatus(200);

    $log = \App\Models\ActivityLog::latest('id')->first();
    expect($log->description)->toContain('PT Mitra Bangun');

    DailyActivityReport::create([
        'user_id' => $this->marketing->id,
        'report_date' => now()->toDateString(),
        'client_name' => 'Calon Pembeli R3',
        'client_phone' => '089999999',
        'lead_source' => 'whatsapp',
        'interaction_type' => 'follow_up',
        'lead_stage' => 'prospek',
        'notes' => 'Follow up kavling A-1',
        'project_id' => $this->projectA->id,
        'unit_id' => $this->unitA1->id,
    ]);

    $this->actingAs($this->founder)
        ->get(route('daily-activity-reports.export-pdf', ['user_id' => $this->marketing->id]))
        ->assertStatus(200)
        ->assertHeader('content-type', 'application/pdf');
});

test('H2: rejected proposal in Proposals\\Index reverts unit status to tersedia/booked and ditolak units are excluded from UnitRefunds', function () {
    $this->unitA1->update(['status' => 'menunggu_persetujuan']);
    $proposal = PriceProposal::create([
        'unit_id' => $this->unitA1->id,
        'hpp_price' => 100000000,
        'proposed_price' => 120000000,
        'margin' => 20000000,
        'proposed_by' => $this->marketing->id,
        'status' => 'menunggu',
    ]);

    Livewire::actingAs($this->founder)
        ->test(ProposalsIndex::class)
        ->call('openApprovalModal', $proposal->id)
        ->set('approval_decision', 'ditolak')
        ->set('approval_notes', 'Harga terlalu rendah')
        ->call('submitApproval');

    expect($proposal->fresh()->status)->toBe('ditolak');
    expect($this->unitA1->fresh()->status)->toBe('tersedia');

    // A unit already marked 'ditolak' (e.g. via Units\Show) must NOT appear as refundable in UnitRefunds
    $this->unitA10->update(['status' => UnitStatus::DITOLAK->value]);
    expect(UnitStatus::label('ditolak'))->toBe('Proposal Ditolak');

    Livewire::actingAs($this->founder)
        ->test(UnitRefundsIndex::class)
        ->call('openCreateModal')
        ->assertViewHas('refundableUnits', fn ($units) => !$units->pluck('id')->contains($this->unitA10->id));
});

test('H4 & L1: LetterNumberService executes zero INFORMATION_SCHEMA queries and QrCodeHelper emits zero PHP 8.4 deprecations', function () {
    DB::enableQueryLog();
    DB::flushQueryLog();

    $num = LetterNumberService::withLock('2026-12-08', fn () => LetterNumberService::generate(LetterNumberService::CODE_SPP, '2026-12-08'));

    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    expect($num)->toContain('/SPP/APA/XII/2026');
    foreach ($queries as $q) {
        expect(strtolower($q['query']))->not->toContain('information_schema');
    }

    $deprecations = [];
    set_error_handler(function (int $severity, string $message) use (&$deprecations) {
        if ($severity === E_DEPRECATED || $severity === E_USER_DEPRECATED) {
            $deprecations[] = $message;
        }
        return false;
    });
    $svgUri = QrCodeHelper::svgDataUri('https://example.test/verify?t=abc');
    restore_error_handler();

    expect($svgUri)->toStartWith('data:image/svg+xml;base64,');
    expect($deprecations)->toBeEmpty();
});

test('M2: cashflow_transactions.unit_id auto-resolves and prevents A-1 filter from matching A-10', function () {
    $booking1 = Booking::create([
        'project_id' => $this->projectA->id,
        'unit_id' => $this->unitA1->id,
        'buyer_name' => 'Buyer A1',
        'buyer_phone' => '08111',
        'booking_type' => 'unit',
        'booking_amount' => 5000000,
        'booking_date' => now()->toDateString(),
        'status' => 'active',
        'created_by' => $this->founder->id,
    ]);

    $booking10 = Booking::create([
        'project_id' => $this->projectA->id,
        'unit_id' => $this->unitA10->id,
        'buyer_name' => 'Buyer A10',
        'buyer_phone' => '08222',
        'booking_type' => 'unit',
        'booking_amount' => 7000000,
        'booking_date' => now()->toDateString(),
        'status' => 'active',
        'created_by' => $this->founder->id,
    ]);

    $trx1 = CashflowTransaction::create([
        'project_id' => $this->projectA->id,
        'type' => 'masuk',
        'category' => 'penjualan_unit',
        'amount' => 5000000,
        'transaction_date' => now()->toDateString(),
        'description' => 'Booking Unit A-1',
        'reference_type' => Booking::class,
        'reference_id' => $booking1->id,
        'created_by' => $this->founder->id,
    ]);

    $trx10 = CashflowTransaction::create([
        'project_id' => $this->projectA->id,
        'type' => 'masuk',
        'category' => 'penjualan_unit',
        'amount' => 7000000,
        'transaction_date' => now()->toDateString(),
        'description' => 'Booking Unit A-10',
        'reference_type' => Booking::class,
        'reference_id' => $booking10->id,
        'created_by' => $this->founder->id,
    ]);

    expect($trx1->unit_id)->toBe($this->unitA1->id);
    expect($trx10->unit_id)->toBe($this->unitA10->id);

    Livewire::actingAs($this->founder)
        ->test(CashflowIndex::class)
        ->set('view_mode', 'unit')
        ->set('filter_unit_id', $this->unitA1->id)
        ->assertSee('Booking Unit A-1')
        ->assertDontSee('Booking Unit A-10');
});

test('M3: User::dealtUnitIds() memoizes per instance and resets on refresh()', function () {
    Booking::create([
        'project_id' => $this->projectA->id,
        'unit_id' => $this->unitA1->id,
        'buyer_name' => 'Buyer Marketing',
        'buyer_phone' => '08111',
        'booking_type' => 'unit',
        'booking_amount' => 5000000,
        'booking_date' => now()->toDateString(),
        'status' => 'active',
        'created_by' => $this->marketing->id,
    ]);

    DB::enableQueryLog();
    DB::flushQueryLog();

    $first = $this->marketing->dealtUnitIds();
    $countAfterFirst = count(DB::getQueryLog());

    // Repeated calls hit memoized cache (zero extra DB queries)
    $this->marketing->dealtUnitIds();
    $this->marketing->hasDealtUnit($this->unitA1->id);
    $this->marketing->hasDealtUnit($this->unitA10->id);
    $countAfterRepeated = count(DB::getQueryLog());

    DB::disableQueryLog();

    expect($first)->toContain($this->unitA1->id);
    expect($countAfterFirst)->toBe(4);
    expect($countAfterRepeated)->toBe(4);

    // Adding a second deal and calling refresh() invalidates memoization
    Booking::create([
        'project_id' => $this->projectA->id,
        'unit_id' => $this->unitA10->id,
        'buyer_name' => 'Buyer Marketing 2',
        'buyer_phone' => '08222',
        'booking_type' => 'unit',
        'booking_amount' => 5000000,
        'booking_date' => now()->toDateString(),
        'status' => 'active',
        'created_by' => $this->marketing->id,
    ]);

    $this->marketing->refresh();
    expect($this->marketing->dealtUnitIds())->toContain($this->unitA10->id);
});

test('M4: OrphanCashflowAuditor detects orphans in batched chunk queries without N+1', function () {
    // Valid cashflow linked to existing booking
    $booking = Booking::create([
        'project_id' => $this->projectA->id,
        'unit_id' => $this->unitA1->id,
        'buyer_name' => 'Valid Buyer',
        'buyer_phone' => '08111',
        'booking_type' => 'unit',
        'booking_amount' => 1000000,
        'booking_date' => now()->toDateString(),
        'status' => 'active',
        'created_by' => $this->founder->id,
    ]);

    CashflowTransaction::create([
        'project_id' => $this->projectA->id,
        'type' => 'masuk',
        'category' => 'penjualan_unit',
        'amount' => 1000000,
        'transaction_date' => now()->toDateString(),
        'description' => 'Valid Trx',
        'reference_type' => Booking::class,
        'reference_id' => $booking->id,
        'created_by' => $this->founder->id,
    ]);

    // Orphan cashflow referencing deleted booking ID
    $orphan = CashflowTransaction::create([
        'project_id' => $this->projectA->id,
        'type' => 'masuk',
        'category' => 'penjualan_unit',
        'amount' => 2000000,
        'transaction_date' => now()->toDateString(),
        'description' => 'Orphan Trx',
        'reference_type' => Booking::class,
        'reference_id' => 999999,
        'created_by' => $this->founder->id,
    ]);

    $orphans = OrphanCashflowAuditor::audit();

    expect($orphans)->toHaveCount(1);
    expect($orphans[0]['id'])->toBe($orphan->id);
});

test('M5: FieldExpenses\\Index paginates via SQL UNION ALL and returns signed material QR URL', function () {
    $worker = Worker::create(['name' => 'Mandor Union', 'type' => 'mandor', 'status' => 'active']);
    $payroll = WorkerUnitPayroll::create([
        'worker_id' => $worker->id,
        'project_id' => $this->projectA->id,
        'unit_id' => $this->unitA1->id,
        'agreed_salary' => 5000000,
        'paid_amount' => 1000000,
        'payment_frequency' => 'mingguan',
        'status' => 'berjalan',
        'created_by' => $this->founder->id,
    ]);

    WorkerSalaryPayment::create([
        'worker_unit_payroll_id' => $payroll->id,
        'payment_date' => '2026-12-07',
        'amount_gross' => 1000000,
        'loan_deduction' => 0,
        'amount_paid' => 1000000,
        'payment_method' => 'Transfer Bank',
        'created_by' => $this->founder->id,
    ]);

    for ($i = 1; $i <= 16; $i++) {
        WeeklyMaterialPurchase::create([
            'project_id' => $this->projectA->id,
            'unit_id' => $this->unitA1->id,
            'pengawas_id' => $this->pengawas->id,
            'purchase_date' => sprintf('2026-11-%02d', $i),
            'item_name' => "Material SQL {$i}",
            'quantity' => 1,
            'unit_measure' => 'pcs',
            'unit_price' => 100000,
            'total_price' => 100000,
            'payment_status' => 'lunas',
        ]);
    }

    Livewire::actingAs($this->founder)
        ->test(FieldExpensesIndex::class)
        ->assertViewHas('expenses', function ($paginator) {
            return $paginator->total() === 17
                && $paginator->count() === 15
                && $paginator->first()['type'] === 'salary'
                && str_contains($paginator->items()[1]['qr_url'], 't=');
        });
});
