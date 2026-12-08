<?php

use App\Actions\Cashflow\DeleteCashflowTransactionAction;
use App\Livewire\GeneralReceipts\Index as GeneralReceiptsIndex;
use App\Livewire\UnitRefunds\Index as UnitRefundsIndex;
use App\Models\Booking;
use App\Models\CashflowTransaction;
use App\Models\EmployeeSalary;
use App\Models\GeneralReceipt;
use App\Models\Project;
use App\Models\Unit;
use App\Models\UnitRefund;
use App\Models\User;
use App\Services\OrphanCashflowAuditor;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach (['founder', 'supervisor', 'admin', 'finance', 'marketing', 'pengawas_project'] as $r) {
        Role::findOrCreate($r, 'web');
    }

    $makeUser = function (string $name, string $email, string $role) {
        $u = User::create([
            'name' => $name,
            'email' => $email,
            'password' => bcrypt('password'),
            'role' => $role,
            'is_active' => true,
        ]);
        $u->assignRole($role);

        return $u;
    };

    $this->founder = $makeUser('Founder Feature', 'founder_feat@example.com', 'founder');
    $this->supervisor = $makeUser('Supervisor Feature', 'supervisor_feat@example.com', 'supervisor');
    $this->admin = $makeUser('Admin Feature', 'admin_feat@example.com', 'admin');
    $this->finance = $makeUser('Finance Feature', 'finance_feat@example.com', 'finance');
    $this->marketing = $makeUser('Marketing Feature', 'marketing_feat@example.com', 'marketing');
    $this->pengawas = $makeUser('Pengawas Feature', 'pengawas_feat@example.com', 'pengawas_project');

    $this->project = Project::create([
        'name' => 'Proyek Grand Atlantik',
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
        'code' => 'GA-01',
        'category' => 'kavling',
        'type' => 'kavling',
        'land_area' => 100,
        'status' => 'booked',
        'hpp' => 150000000,
        'final_selling_price' => 150000000,
        'created_by' => $this->founder->id,
    ]);

    Booking::create([
        'project_id' => $this->project->id,
        'unit_id' => $this->unit->id,
        'buyer_name' => 'Hendra Konsumen',
        'buyer_phone' => '081277778888',
        'booking_amount' => 10000000,
        'dp_amount' => 10000000,
        'booking_date' => '2026-12-01',
        'status' => 'active',
        'created_by' => $this->founder->id,
    ]);
});

// =========================================================================
// Feature 1: Estimasi Pengembalian on UnitRefunds
// =========================================================================

test('UnitRefunds stores, edits, displays, and prints Estimasi Pengembalian in PDF and public verify page', function () {
    Livewire::actingAs($this->founder)
        ->test(UnitRefundsIndex::class)
        ->call('openCreateModal')
        ->call('selectRefundUnit', $this->unit->id)
        ->set('refund_date', '2026-12-08')
        ->set('estimated_refund_date', '2026-12-22')
        ->set('estimated_refund_note', 'Maksimal 14 hari kerja')
        ->set('total_paid_amount', '10.000.000')
        ->set('deduction_amount', '1.000.000')
        ->set('reason', 'Pembatalan atas permintaan konsumen')
        ->call('save')
        ->assertHasNoErrors();

    $refund = UnitRefund::where('unit_id', $this->unit->id)->first();
    expect($refund)->not->toBeNull()
        ->and($refund->estimated_refund_date->format('Y-m-d'))->toBe('2026-12-22')
        ->and($refund->estimated_refund_note)->toBe('Maksimal 14 hari kerja')
        ->and($refund->estimated_refund_label)->toContain('22 Desember 2026')
        ->and($refund->estimated_refund_label)->toContain('Maksimal 14 hari kerja');

    // Table renders estimate badge
    $this->actingAs($this->founder)
        ->get(route('unit-refunds.index'))
        ->assertOk()
        ->assertSee('Maksimal 14 hari kerja');

    // PDF streams cleanly (200 OK)
    $this->actingAs($this->founder)
        ->get(route('unit-refunds.pdf', $refund->uuid))
        ->assertOk();

    // Public QR verify page displays Estimasi Pengembalian
    $this->get(route('verify.unit-refund', $refund->uuid))
        ->assertOk()
        ->assertSee('Estimasi Pengembalian')
        ->assertSee('22 Desember 2026')
        ->assertSee('Maksimal 14 hari kerja');

    // Editing updates estimated refund fields cleanly
    Livewire::actingAs($this->founder)
        ->test(UnitRefundsIndex::class)
        ->call('editRefund', $refund->id)
        ->assertSet('estimated_refund_date', '2026-12-22')
        ->assertSet('estimated_refund_note', 'Maksimal 14 hari kerja')
        ->set('estimated_refund_date', '2026-12-30')
        ->set('estimated_refund_note', 'Diperpanjang sesuai kesepakatan')
        ->call('save')
        ->assertHasNoErrors();

    expect($refund->fresh()->estimated_refund_date->format('Y-m-d'))->toBe('2026-12-30')
        ->and($refund->fresh()->estimated_refund_note)->toBe('Diperpanjang sesuai kesepakatan');
});

// =========================================================================
// Feature 2: Kwitansi Pembayaran Umum (GeneralReceipts)
// =========================================================================

test('GeneralReceipts enforces role access across index and PDF routes', function () {
    foreach ([$this->founder, $this->supervisor, $this->admin, $this->finance] as $allowed) {
        $this->actingAs($allowed)->get(route('general-receipts.index'))->assertOk();
    }

    foreach ([$this->marketing, $this->pengawas] as $denied) {
        $this->actingAs($denied)->get(route('general-receipts.index'))->assertForbidden();
    }

    $receipt = GeneralReceipt::create([
        'category' => 'lainnya',
        'type' => 'masuk',
        'receipt_date' => '2026-12-08',
        'receipt_city' => 'Pekanbaru',
        'party_name' => 'PT Mitra Umum',
        'payment_for' => 'Pembayaran Sewa Ruang',
        'amount' => 3500000,
        'payment_method' => 'Transfer Bank',
        'signer_name' => $this->founder->name,
        'signer_position' => 'Direktur Utama',
        'created_by' => $this->founder->id,
    ]);

    foreach ([$this->marketing, $this->pengawas] as $denied) {
        $this->actingAs($denied)->get(route('general-receipts.pdf', $receipt->uuid))->assertForbidden();
    }

    $this->actingAs($this->finance)->get(route('general-receipts.pdf', $receipt->uuid))->assertOk();
});

test('GeneralReceipts supports unit auto-fill, salary quick-fill, general category, PDF, and public QR verification', function () {
    // 1. Unit category auto-fills buyer and payment_for; defaults record_cashflow = false
    Livewire::actingAs($this->finance)
        ->test(GeneralReceiptsIndex::class)
        ->call('openCreateModal')
        ->set('category', 'unit')
        ->set('project_id', (string) $this->project->id)
        ->set('unit_id', (string) $this->unit->id)
        ->assertSet('party_name', 'Hendra Konsumen')
        ->assertSet('party_phone', '081277778888')
        ->set('amount', '15.000.000')
        ->call('save')
        ->assertHasNoErrors();

    $unitRcp = GeneralReceipt::where('category', 'unit')->first();
    expect($unitRcp)->not->toBeNull()
        ->and($unitRcp->receipt_number)->toContain('/KWT/APA/')
        ->and((float) $unitRcp->amount)->toBe(15000000.0)
        ->and($unitRcp->record_cashflow)->toBeFalse()
        ->and(CashflowTransaction::where('reference_type', GeneralReceipt::class)->where('reference_id', $unitRcp->id)->exists())->toBeFalse();

    // 2. Salary category quick-fill + optional cashflow sync
    $sal = EmployeeSalary::create([
        'employee_name' => 'Rina Staf Keuangan',
        'employee_type' => 'staf',
        'position' => 'Accounting',
        'basic_salary' => 5000000,
        'allowance' => 500000,
        'bonus' => 0,
        'deductions' => 0,
        'net_salary' => 5500000,
        'bank_name' => 'BCA',
        'bank_account_number' => '8881234567',
        'created_by' => $this->founder->id,
    ]);

    Livewire::actingAs($this->founder)
        ->test(GeneralReceiptsIndex::class)
        ->call('openCreateModal')
        ->set('category', 'gaji')
        ->assertSet('type', 'keluar')
        ->set('quick_payee_ref', 'salary:' . $sal->id)
        ->assertSet('party_name', 'Rina Staf Keuangan')
        ->assertSet('amount', '5.500.000')
        ->set('record_cashflow', true)
        ->call('save')
        ->assertHasNoErrors();

    $salRcp = GeneralReceipt::where('category', 'gaji')->first();
    expect($salRcp)->not->toBeNull()
        ->and($salRcp->type)->toBe('keluar')
        ->and((float) $salRcp->amount)->toBe(5500000.0)
        ->and($salRcp->record_cashflow)->toBeTrue();

    $cf = CashflowTransaction::where('reference_type', GeneralReceipt::class)
        ->where('reference_id', $salRcp->id)
        ->first();
    expect($cf)->not->toBeNull()
        ->and($cf->type)->toBe('keluar')
        ->and($cf->category)->toBe('upah_pekerja')
        ->and((float) $cf->amount)->toBe(5500000.0);

    // 3. General ('lainnya') free-text receipt by Admin cannot sync cashflow
    Livewire::actingAs($this->admin)
        ->test(GeneralReceiptsIndex::class)
        ->call('openCreateModal')
        ->set('category', 'lainnya')
        ->set('type', 'keluar')
        ->set('party_name', 'Notaris Sari SH')
        ->set('payment_for', 'Biaya Pengurusan Pemecahan Sertifikat')
        ->set('amount', '2.500.000')
        ->set('record_cashflow', true)
        ->call('save')
        ->assertHasNoErrors();

    $genRcp = GeneralReceipt::where('party_name', 'Notaris Sari SH')->first();
    expect($genRcp)->not->toBeNull()
        ->and($genRcp->record_cashflow)->toBeFalse()
        ->and(CashflowTransaction::where('reference_type', GeneralReceipt::class)->where('reference_id', $genRcp->id)->exists())->toBeFalse();

    // 4. PDF & Public QR verification (without login)
    $this->actingAs($this->founder)
        ->get(route('general-receipts.pdf', $salRcp->uuid))
        ->assertOk();

    auth()->logout();
    $this->get(route('verify.general-receipt', $salRcp->uuid))
        ->assertOk()
        ->assertSee($salRcp->receipt_number)
        ->assertSee('Rina Staf Keuangan')
        ->assertSee('5.500.000');
});

test('GeneralReceipts cashflow deletion & receipt deletion remain orphan-free and respect delete permissions', function () {
    Livewire::actingAs($this->founder)
        ->test(GeneralReceiptsIndex::class)
        ->call('openCreateModal')
        ->set('category', 'operasional')
        ->set('type', 'keluar')
        ->set('party_name', 'CV Listrik Mandiri')
        ->set('payment_for', 'Pemasangan Tiang PJU Kawasan')
        ->set('amount', '4.000.000')
        ->set('record_cashflow', true)
        ->call('save')
        ->assertHasNoErrors();

    $rcp = GeneralReceipt::where('party_name', 'CV Listrik Mandiri')->firstOrFail();
    $cf = CashflowTransaction::where('reference_type', GeneralReceipt::class)->where('reference_id', $rcp->id)->firstOrFail();

    // Deleting cashflow resets record_cashflow = false without wiping receipt
    app(DeleteCashflowTransactionAction::class)->execute($cf);
    expect($rcp->fresh()->record_cashflow)->toBeFalse()
        ->and(OrphanCashflowAuditor::audit())->toBeEmpty();

    // Re-enable cashflow on edit, then verify Finance cannot delete while Founder can delete cleanly
    Livewire::actingAs($this->founder)
        ->test(GeneralReceiptsIndex::class)
        ->call('editReceipt', $rcp->id)
        ->set('amount', '4.500.000')
        ->set('record_cashflow', true)
        ->call('save');

    expect((float) CashflowTransaction::where('reference_type', GeneralReceipt::class)->where('reference_id', $rcp->id)->value('amount'))
        ->toBe(4500000.0);

    Livewire::actingAs($this->finance)
        ->test(GeneralReceiptsIndex::class)
        ->call('deleteReceipt', $rcp->id);
    expect(GeneralReceipt::find($rcp->id))->not->toBeNull();

    Livewire::actingAs($this->founder)
        ->test(GeneralReceiptsIndex::class)
        ->call('deleteReceipt', $rcp->id);
    expect(GeneralReceipt::find($rcp->id))->toBeNull()
        ->and(CashflowTransaction::where('reference_type', GeneralReceipt::class)->where('reference_id', $rcp->id)->exists())->toBeFalse()
        ->and(OrphanCashflowAuditor::audit())->toBeEmpty();
});

test('GeneralReceipts always shows issuer QR and makes recipient signature optional via show_signature toggle', function () {
    // 1. Default create uses show_signature = false (QR penerbit wajib ada, tanda tangan penerima tidak ditampilkan)
    Livewire::actingAs($this->founder)
        ->test(GeneralReceiptsIndex::class)
        ->call('openCreateModal')
        ->assertSet('show_signature', false)
        ->set('category', 'lainnya')
        ->set('type', 'masuk')
        ->set('party_name', 'Budi Tanpa TTD')
        ->set('payment_for', 'Pembayaran Administrasi Umum')
        ->set('amount', '1.000.000')
        ->call('save')
        ->assertHasNoErrors();

    $rcp = GeneralReceipt::where('party_name', 'Budi Tanpa TTD')->firstOrFail();
    expect($rcp->show_signature)->toBeFalse();

    $htmlNoRecipientSig = view('general_receipts.pdf', [
        'receipt' => $rcp,
        'terbilang' => 'Satu Juta Rupiah',
        'logoDataUri' => 'data:image/svg+xml;base64,',
        'verifyUrl' => route('verify.general-receipt', $rcp->uuid),
        'qrCodeUrl' => 'data:image/svg+xml;base64,',
    ])->render();

    expect($htmlNoRecipientSig)
        ->toContain('class="sig-qr-table"')
        ->toContain('Terverifikasi Secara Digital')
        ->toContain(strtoupper($rcp->signer_name))
        ->not->toContain('class="sig-right"')
        ->not->toContain('class="sig-space-right"');

    // 2. Edit and enable show_signature = true (QR penerbit tetap ada + kolom TTD penerima tampil)
    Livewire::actingAs($this->founder)
        ->test(GeneralReceiptsIndex::class)
        ->call('editReceipt', $rcp->id)
        ->assertSet('show_signature', false)
        ->set('show_signature', true)
        ->call('save')
        ->assertHasNoErrors();

    expect($rcp->fresh()->show_signature)->toBeTrue();

    $htmlWithRecipientSig = view('general_receipts.pdf', [
        'receipt' => $rcp->fresh(),
        'terbilang' => 'Satu Juta Rupiah',
        'logoDataUri' => 'data:image/svg+xml;base64,',
        'verifyUrl' => route('verify.general-receipt', $rcp->uuid),
        'qrCodeUrl' => 'data:image/svg+xml;base64,',
    ])->render();

    expect($htmlWithRecipientSig)
        ->toContain('class="sig-qr-table"')
        ->toContain('Terverifikasi Secara Digital')
        ->toContain('class="sig-right"')
        ->toContain('class="sig-space-right"')
        ->toContain('BUDI TANPA TTD');

    $this->actingAs($this->founder)
        ->get(route('general-receipts.pdf', $rcp->uuid))
        ->assertOk();
});

