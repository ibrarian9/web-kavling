<?php

use App\Livewire\EmployeeSalaries\Index as EmployeeSalariesIndex;
use App\Livewire\Installments\Index as InstallmentsIndex;
use App\Livewire\ManualInvoices\Index as ManualInvoicesIndex;
use App\Livewire\Payables\Index as PayablesIndex;
use App\Livewire\Projects\Show as ProjectsShow;
use App\Livewire\UnitRefunds\Index as UnitRefundsIndex;
use App\Livewire\Units\Index as UnitsIndex;
use App\Livewire\Units\Show as UnitsShow;
use App\Models\Booking;
use App\Models\InstallmentPayment;
use App\Models\ManualInvoice;
use App\Models\OfficialDocument;
use App\Models\PriceProposal;
use App\Models\Project;
use App\Models\ProjectPayment;
use App\Models\Unit;
use App\Models\UnitInstallment;
use App\Models\User;
use App\Models\WeeklyMaterialPurchase;
use App\Models\Worker;
use App\Models\WorkerAssignment;
use App\Models\WorkerSalaryPayment;
use App\Models\WorkerUnitPayroll;
use App\Support\QrCodeHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    foreach (['founder', 'supervisor', 'admin', 'finance', 'marketing', 'pengawas_project'] as $role) {
        Role::findOrCreate($role, 'web');
    }

    $this->founder = User::factory()->create([
        'name' => 'Founder Awal',
        'role' => 'founder',
        'nik' => '1471010101010001',
        'position' => 'Direktur Utama',
        'is_active' => true,
    ]);
    $this->founder->assignRole('founder');

    $this->admin = User::factory()->create(['name' => 'Admin Ops', 'role' => 'admin', 'is_active' => true]);
    $this->admin->assignRole('admin');

    $this->finance = User::factory()->create(['name' => 'Finance Staff', 'role' => 'finance', 'is_active' => true]);
    $this->finance->assignRole('finance');

    $this->marketing = User::factory()->create(['name' => 'Marketing Staff', 'role' => 'marketing', 'is_active' => true]);
    $this->marketing->assignRole('marketing');

    $this->pengawas = User::factory()->create(['name' => 'Pengawas Lapangan', 'role' => 'pengawas_project', 'is_active' => true]);
    $this->pengawas->assignRole('pengawas_project');

    $this->project = Project::create([
        'name' => 'Grand Audit Residence',
        'location' => 'Pekanbaru',
        'standard_land_area' => 120,
        'excess_price_per_sqm' => 500000,
        'base_price' => 150000000,
        'total_project_price' => 1000000000,
        'status' => 'aktif',
        'created_by' => $this->founder->id,
    ]);
});

test('offline QR code helper generates local SVG data URI without external HTTP calls', function () {
    $uri = QrCodeHelper::svgDataUri('https://example.test/verify/123');
    expect($uri)->toStartWith('data:image/svg+xml;base64,');
    $decoded = base64_decode(substr($uri, strlen('data:image/svg+xml;base64,')));
    expect($decoded)->toContain('<svg');
});

test('installments index eliminates Blade N+1 queries on remaining_balance aggregation', function () {
    for ($i = 1; $i <= 15; $i++) {
        $unit = Unit::create([
            'project_id' => $this->project->id,
            'code' => 'N1-' . str_pad((string) $i, 2, '0', STR_PAD_LEFT),
            'category' => 'kavling',
            'land_area' => 120,
            'hpp' => 100000000,
            'final_selling_price' => 150000000,
            'status' => 'terjual',
            'created_by' => $this->founder->id,
        ]);

        $inst = UnitInstallment::create([
            'unit_id' => $unit->id,
            'total_price' => 150000000,
            'down_payment' => 30000000,
            'installment_count' => 12,
            'installment_amount' => 10000000,
            'start_date' => now()->toDateString(),
            'status' => 'berjalan',
        ]);

        InstallmentPayment::create([
            'unit_installment_id' => $inst->id,
            'amount_paid' => 10000000,
            'payment_date' => now()->toDateString(),
            'payment_method' => 'Transfer Bank',
            'created_by' => $this->founder->id,
        ]);
    }

    $this->actingAs($this->founder);

    DB::flushQueryLog();
    DB::enableQueryLog();

    Livewire::test(InstallmentsIndex::class)
        ->assertStatus(200)
        ->assertSee('Rp 1.650.000.000');

    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    // Previously fired 2x15 + base = 50+ queries; should now stay well under 20 regardless of row count
    expect(count($queries))->toBeLessThan(20);
});

test('OfficialDocument reflects updated Founder profile immediately without Octane static cache staleness', function () {
    $unit = Unit::create([
        'project_id' => $this->project->id,
        'code' => 'OCT-01',
        'category' => 'kavling',
        'land_area' => 120,
        'hpp' => 100000000,
        'final_selling_price' => 150000000,
        'status' => 'terjual',
        'created_by' => $this->founder->id,
    ]);

    $proposal = PriceProposal::create([
        'unit_id' => $unit->id,
        'hpp_price' => 100000000,
        'proposed_price' => 150000000,
        'margin' => 50000000,
        'status' => 'disetujui',
        'proposed_by' => $this->founder->id,
    ]);

    $doc = OfficialDocument::create([
        'unit_id' => $unit->id,
        'price_proposal_id' => $proposal->id,
        'buyer_name' => 'Pembeli Uji',
        'buyer_contact' => '081200001111',
        'issued_by' => $this->admin->id, // Non-founder issuer so accessor falls back to Founder profile
        'issued_at' => now(),
    ]);

    expect($doc->effective_seller_name)->toBe('Founder Awal');
    expect($doc->effective_seller_nik)->toBe('1471010101010001');

    // Founder updates their profile
    $this->founder->update([
        'name' => 'Founder Baru Terupdate',
        'nik' => '1471099999990009',
    ]);

    $freshDoc = OfficialDocument::find($doc->id);
    expect($freshDoc->effective_seller_name)->toBe('Founder Baru Terupdate');
    expect($freshDoc->effective_seller_nik)->toBe('1471099999990009');
});

test('full buy -> refund -> re-sell lifecycle isolates Buyer 1 data from available unit and Buyer 2', function () {
    $unit = Unit::create([
        'project_id' => $this->project->id,
        'code' => 'RFD-RESALE-01',
        'category' => 'kavling',
        'land_area' => 120,
        'hpp' => 100000000,
        'final_selling_price' => 180000000,
        'status' => 'terjual',
        'created_by' => $this->founder->id,
    ]);

    // Buyer #1 purchases the unit
    $booking1 = Booking::create([
        'project_id' => $this->project->id,
        'unit_id' => $unit->id,
        'buyer_name' => 'Pembeli Pertama Lama',
        'buyer_phone' => '081111111111',
        'booking_amount' => 10000000,
        'dp_amount' => 20000000,
        'booking_date' => now()->subDays(10)->toDateString(),
        'status' => 'converted',
        'created_by' => $this->founder->id,
    ]);

    $proposal1 = PriceProposal::create([
        'unit_id' => $unit->id,
        'booking_id' => $booking1->id,
        'hpp_price' => 100000000,
        'proposed_price' => 180000000,
        'margin' => 80000000,
        'status' => 'disetujui',
        'proposed_by' => $this->founder->id,
    ]);

    $doc1 = OfficialDocument::create([
        'unit_id' => $unit->id,
        'price_proposal_id' => $proposal1->id,
        'buyer_name' => 'Pembeli Pertama Lama',
        'buyer_contact' => '081111111111',
        'issued_by' => $this->founder->id,
        'issued_at' => now()->subDays(9),
    ]);

    $installment1 = UnitInstallment::create([
        'unit_id' => $unit->id,
        'official_document_id' => $doc1->id,
        'total_price' => 180000000,
        'down_payment' => 30000000,
        'installment_count' => 12,
        'installment_amount' => 12500000,
        'start_date' => now()->subDays(8)->toDateString(),
        'status' => 'berjalan',
    ]);

    // Process Unit Refund for Buyer #1
    $this->actingAs($this->admin);
    Livewire::test(UnitRefundsIndex::class)
        ->call('openCreateModal')
        ->set('unit_id', (string) $unit->id)
        ->set('total_paid_amount', '30.000.000')
        ->set('deduction_amount', '2.000.000')
        ->set('reason', 'Pembeli batal lanjut KPR')
        ->call('save')
        ->assertHasNoErrors();

    $unit->refresh();
    expect($unit->status)->toBe('tersedia');
    expect($booking1->fresh()->status)->toBe('refunded');
    expect($installment1->fresh()->status)->toBe('dibatalkan');
    expect($proposal1->fresh()->status)->toBe('ditolak');
    expect($unit->officialDocument)->toBeNull();
    expect($unit->activeBooking)->toBeNull();
    expect($unit->installment)->toBeNull();
    expect($unit->buyer_name)->toBe('Konsumen Pembeli');

    // Verify Units\Show, Projects\Show, Units\Index do NOT leak Buyer #1 as active buyer
    $this->actingAs($this->founder);
    Livewire::test(UnitsShow::class, ['id' => $unit->id])
        ->assertStatus(200)
        ->assertDontSee('Rincian Booking Fee & Tanda Jadi Pembeli')
        ->assertSee('Riwayat Surat Refund Unit');

    Livewire::test(ProjectsShow::class, ['id' => $this->project->id])
        ->assertStatus(200)
        ->assertDontSee('Pembeli Pertama Lama');

    Livewire::test(UnitsIndex::class)
        ->assertStatus(200);

    // Buyer #2 purchases the refunded unit
    $booking2 = Booking::create([
        'project_id' => $this->project->id,
        'unit_id' => $unit->id,
        'buyer_name' => 'Pembeli Kedua Baru',
        'buyer_phone' => '082222222222',
        'booking_amount' => 15000000,
        'dp_amount' => 25000000,
        'booking_date' => now()->toDateString(),
        'status' => 'converted',
        'created_by' => $this->founder->id,
    ]);

    $proposal2 = PriceProposal::create([
        'unit_id' => $unit->id,
        'booking_id' => $booking2->id,
        'hpp_price' => 100000000,
        'proposed_price' => 195000000,
        'margin' => 95000000,
        'status' => 'disetujui',
        'proposed_by' => $this->founder->id,
    ]);

    $doc2 = OfficialDocument::create([
        'unit_id' => $unit->id,
        'price_proposal_id' => $proposal2->id,
        'buyer_name' => 'Pembeli Kedua Baru',
        'buyer_contact' => '082222222222',
        'issued_by' => $this->founder->id,
        'issued_at' => now(),
    ]);

    $unit->update(['status' => 'terjual', 'final_selling_price' => 195000000]);
    $unit->refresh();

    expect($unit->officialDocument->id)->toBe($doc2->id);
    expect($unit->activeBooking->id)->toBe($booking2->id);
    expect($unit->buyer_name)->toBe('Pembeli Kedua Baru');

    Livewire::test(ProjectsShow::class, ['id' => $this->project->id])
        ->assertStatus(200)
        ->assertSee('Pembeli Kedua Baru')
        ->assertDontSee('Pembeli Pertama Lama');
});

test('refund modal hides forbidden Profile link for Admin while showing it for Founder', function () {
    $this->actingAs($this->admin);
    Livewire::test(UnitRefundsIndex::class)
        ->call('openCreateModal')
        ->assertDontSee(route('profile.index'));

    $this->actingAs($this->founder);
    Livewire::test(UnitRefundsIndex::class)
        ->call('openCreateModal')
        ->assertSee(route('profile.index'));
});

test('direct URL role guards block unauthorized roles across pages and PDF controllers', function () {
    $unit = Unit::create([
        'project_id' => $this->project->id,
        'code' => 'SEC-01',
        'category' => 'kavling',
        'land_area' => 120,
        'hpp' => 100000000,
        'final_selling_price' => 150000000,
        'status' => 'terjual',
        'created_by' => $this->founder->id,
    ]);

    $landPayment = ProjectPayment::create([
        'project_id' => $this->project->id,
        'amount_paid' => 50000000,
        'payment_date' => now()->toDateString(),
        'payment_method' => 'transfer',
        'created_by' => $this->founder->id,
    ]);

    $proposal = PriceProposal::create([
        'unit_id' => $unit->id,
        'hpp_price' => 100000000,
        'proposed_price' => 150000000,
        'margin' => 50000000,
        'status' => 'disetujui',
        'proposed_by' => $this->founder->id,
    ]);

    $doc = OfficialDocument::create([
        'unit_id' => $unit->id,
        'price_proposal_id' => $proposal->id,
        'buyer_name' => 'Konsumen Rahasia',
        'buyer_contact' => '081234567890',
        'issued_by' => $this->founder->id,
        'issued_at' => now(),
    ]);

    $worker = Worker::create([
        'name' => 'Mandor Uji',
        'type' => 'mandor',
        'status' => 'active',
    ]);

    $payroll = WorkerUnitPayroll::create([
        'worker_id' => $worker->id,
        'project_id' => $this->project->id,
        'unit_id' => $unit->id,
        'agreed_salary' => 15000000,
        'paid_amount' => 5000000,
        'status' => 'berjalan',
        'created_by' => $this->founder->id,
    ]);

    $salaryPayment = WorkerSalaryPayment::create([
        'worker_unit_payroll_id' => $payroll->id,
        'amount_gross' => 5000000,
        'loan_deduction' => 0,
        'amount_paid' => 5000000,
        'payment_date' => now()->toDateString(),
        'payment_method' => 'cash',
        'created_by' => $this->founder->id,
    ]);

    $material = WeeklyMaterialPurchase::create([
        'project_id' => $this->project->id,
        'unit_id' => $unit->id,
        'pengawas_id' => $this->pengawas->id,
        'item_name' => 'Besi Beton',
        'quantity' => 10,
        'unit_price' => 100000,
        'total_price' => 1000000,
        'purchase_date' => now()->toDateString(),
        'payment_status' => 'lunas',
    ]);

    $invoice = ManualInvoice::create([
        'project_id' => $this->project->id,
        'unit_id' => $unit->id,
        'recipient_name' => 'Client Invoice',
        'type' => 'masuk',
        'category' => 'penjualan_unit',
        'amount' => 10000000,
        'invoice_date' => now()->toDateString(),
        'status' => 'lunas',
        'payment_method' => 'Transfer Bank',
        'created_by' => $this->founder->id,
    ]);

    // 1. Admin is blocked 403 from financial/HPP/expense pages and PDFs
    $this->actingAs($this->admin);
    Livewire::test(PayablesIndex::class)->assertStatus(403);
    Livewire::test(ManualInvoicesIndex::class)->assertStatus(403);
    $this->get(route('cashflow.export-pdf'))->assertStatus(403);
    $this->get(route('cashflow.export-excel'))->assertStatus(403);
    $this->get(route('projects.land-payments-pdf', $this->project->id))->assertStatus(403);
    $this->get(route('projects.sales-profit-pdf', $this->project->id))->assertStatus(403);
    $this->get(route('land-payment.receipt', $landPayment->uuid))->assertStatus(403);
    $this->get(route('material-purchases.receipt', $material->id))->assertStatus(403);
    $this->get(route('payroll.receipt', $salaryPayment->uuid))->assertStatus(403);
    $this->get(route('field-expenses.export-pdf'))->assertStatus(403);
    $this->get(route('documents.stream', $doc->id))->assertStatus(403);
    $this->get(route('documents.spjb-pdf', $doc->id))->assertStatus(403);
    $this->get(route('units.payroll.spk-pdf', $payroll->id))->assertStatus(403);
    $this->get(route('manual-invoices.pdf', $invoice->uuid))->assertStatus(403);

    // 2. Marketing is blocked 403 from cost/HPP/land/wage PDFs, but allowed on SPP documents
    $this->actingAs($this->marketing);
    Livewire::test(PayablesIndex::class)->assertStatus(403);
    $this->get(route('cashflow.export-pdf'))->assertStatus(403);
    $this->get(route('projects.land-payments-pdf', $this->project->id))->assertStatus(403);
    $this->get(route('projects.sales-profit-pdf', $this->project->id))->assertStatus(403);
    $this->get(route('land-payment.receipt', $landPayment->uuid))->assertStatus(403);
    $this->get(route('material-purchases.receipt', $material->id))->assertStatus(403);
    $this->get(route('payroll.receipt', $salaryPayment->uuid))->assertStatus(403);
    $this->get(route('field-expenses.export-pdf'))->assertStatus(403);
    $this->get(route('units.payroll.spk-pdf', $payroll->id))->assertStatus(403);
    $this->get(route('documents.stream', $doc->id))->assertStatus(200);

    // 3. Pengawas Project (assigned to project) is allowed on assigned field expenses/material/payroll/SPK, blocked on financial/SPP reports
    WorkerAssignment::create([
        'user_id' => $this->pengawas->id,
        'project_id' => $this->project->id,
        'assigned_role' => 'Pengawas Lapangan',
        'status' => 'active',
        'start_date' => now()->toDateString(),
    ]);
    $this->actingAs($this->pengawas);
    Livewire::test(PayablesIndex::class)->assertStatus(403);
    $this->get(route('documents.stream', $doc->id))->assertStatus(403);
    $this->get(route('projects.sales-profit-pdf', $this->project->id))->assertStatus(403);
    $this->get(route('cashflow.export-pdf'))->assertStatus(403);
    $this->get(route('material-purchases.receipt', $material->id))->assertStatus(200);
    $this->get(route('payroll.receipt', $salaryPayment->uuid))->assertStatus(200);
    $this->get(route('units.payroll.spk-pdf', $payroll->id))->assertStatus(200);
    $this->get(route('field-expenses.export-pdf'))->assertStatus(200);

    // 4. Finance keeps full access to financial & operational PDFs
    $this->actingAs($this->finance);
    Livewire::test(PayablesIndex::class)->assertStatus(200);
    Livewire::test(ManualInvoicesIndex::class)->assertStatus(200);
    $this->get(route('cashflow.export-pdf'))->assertStatus(200);
    $this->get(route('projects.land-payments-pdf', $this->project->id))->assertStatus(200);
    $this->get(route('projects.sales-profit-pdf', $this->project->id))->assertStatus(200);
    $this->get(route('land-payment.receipt', $landPayment->uuid))->assertStatus(200);
    $this->get(route('material-purchases.receipt', $material->id))->assertStatus(200);
    $this->get(route('payroll.receipt', $salaryPayment->uuid))->assertStatus(200);
    $this->get(route('documents.stream', $doc->id))->assertStatus(200);
    $this->get(route('manual-invoices.pdf', $invoice->uuid))->assertStatus(200);
});

test('EmployeeSalaries selecting user_id populates name and position cleanly without dynamic property error', function () {
    $this->actingAs($this->founder);

    Livewire::test(EmployeeSalariesIndex::class)
        ->call('openSalaryModal')
        ->set('user_id', $this->finance->id)
        ->assertSet('employee_name', 'Finance Staff')
        ->assertSet('position', 'Finance')
        ->assertHasNoErrors();
});
