<?php

namespace Tests\Feature;

use App\Livewire\UnitRefunds\Index;
use App\Models\Booking;
use App\Models\CashflowTransaction;
use App\Models\ExternalProject;
use App\Models\ExternalProjectMaterial;
use App\Models\InstallmentPayment;
use App\Models\ManualInvoice;
use App\Models\OfferLetter;
use App\Models\OfficialDocument;
use App\Models\PriceProposal;
use App\Models\Project;
use App\Models\Unit;
use App\Models\UnitInstallment;
use App\Models\UnitRefund;
use App\Models\User;
use App\Services\LetterNumberService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class UnitRefundTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $role, array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'role' => $role,
            'is_active' => true,
        ], $overrides));
    }

    private function createSoldUnitFixture(User $creator): array
    {
        $project = Project::create([
            'name' => 'Griya Atlantik Refund Test',
            'location' => 'Pekanbaru',
            'standard_land_area' => 120,
            'base_price' => 200000000,
            'excess_price_per_sqm' => 1500000,
            'created_by' => $creator->id,
        ]);

        $unit = Unit::create([
            'project_id' => $project->id,
            'code' => 'RFD-A01',
            'category' => 'kavling',
            'type' => 'Standar 120',
            'land_area' => 120,
            'hpp' => 180000000,
            'final_selling_price' => 220000000,
            'status' => 'terjual',
            'created_by' => $creator->id,
        ]);

        $booking = Booking::create([
            'project_id' => $project->id,
            'unit_id' => $unit->id,
            'buyer_name' => 'Budi Santoso',
            'buyer_phone' => '081234567890',
            'booking_type' => 'unit',
            'booking_amount' => 5000000,
            'dp_amount' => 30000000,
            'booking_date' => '2026-10-01',
            'status' => 'converted',
            'created_by' => $creator->id,
        ]);

        $proposal = PriceProposal::create([
            'unit_id' => $unit->id,
            'hpp_price' => 180000000,
            'proposed_price' => 220000000,
            'margin' => 40000000,
            'proposed_by' => $creator->id,
            'status' => 'disetujui',
        ]);

        $doc = OfficialDocument::create([
            'unit_id' => $unit->id,
            'price_proposal_id' => $proposal->id,
            'document_number' => '001/SPP/APA/X/2026',
            'buyer_name' => 'Budi Santoso',
            'buyer_nik' => '1471012345670001',
            'buyer_contact' => '081234567890',
            'buyer_address' => 'Jl. Sudirman No. 10, Pekanbaru',
            'issued_by' => $creator->id,
            'issued_at' => '2026-10-05',
        ]);

        $installment = UnitInstallment::create([
            'unit_id' => $unit->id,
            'official_document_id' => $doc->id,
            'total_price' => 220000000,
            'down_payment' => 30000000,
            'installment_count' => 10,
            'installment_amount' => 19000000,
            'start_date' => '2026-11-01',
            'status' => 'berjalan',
        ]);

        InstallmentPayment::create([
            'unit_installment_id' => $installment->id,
            'payment_date' => '2026-11-05',
            'amount_paid' => 20000000,
            'payment_method' => 'Transfer Bank',
            'created_by' => $creator->id,
        ]);

        return compact('project', 'unit', 'booking', 'proposal', 'doc', 'installment');
    }

    public function test_founder_admin_and_supervisor_can_access_unit_refunds_while_other_roles_are_forbidden(): void
    {
        $founder = $this->createUserWithRole('founder');
        $fixture = $this->createSoldUnitFixture($founder);

        $refund = UnitRefund::create([
            'project_id' => $fixture['project']->id,
            'unit_id' => $fixture['unit']->id,
            'previous_unit_status' => 'terjual',
            'buyer_name' => 'Budi Santoso',
            'total_paid_amount' => 55000000,
            'deduction_amount' => 5000000,
            'refund_amount' => 50000000,
            'refund_date' => '2026-12-07',
            'reason' => 'Pembatalan atas permintaan konsumen',
            'signer_name' => $founder->name,
            'signer_position' => 'Direktur Utama',
            'created_by' => $founder->id,
        ]);

        // Role yang diizinkan: founder, admin, supervisor
        foreach (['founder', 'admin', 'supervisor'] as $allowedRole) {
            $user = $this->createUserWithRole($allowedRole);
            $this->actingAs($user)
                ->get(route('unit-refunds.index'))
                ->assertOk()
                ->assertSee('Refund Unit');

            $this->actingAs($user)
                ->get(route('unit-refunds.pdf', $refund->uuid))
                ->assertOk()
                ->assertHeader('content-type', 'application/pdf');
        }

        // Role lain ditolak 403
        foreach (['finance', 'marketing', 'pengawas_project'] as $deniedRole) {
            $user = $this->createUserWithRole($deniedRole);
            $this->actingAs($user)
                ->get(route('unit-refunds.index'))
                ->assertForbidden();

            $this->actingAs($user)
                ->get(route('unit-refunds.pdf', $refund->uuid))
                ->assertForbidden();
        }
    }

    public function test_admin_can_process_unit_refund_restore_unit_record_cashflow_and_generate_pdf_letter(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 7, 10, 0, 0));

        try {
            $admin = $this->createUserWithRole('admin', [
                'name' => 'Siti Admin',
                'position' => 'Admin PT. ATLANTIK PERKASA ABADI',
            ]);
            $fixture = $this->createSoldUnitFixture($admin);

            // Sudah ada 1 SPP pada 2026 (001/SPP/APA/X/2026) -> Surat Refund harus otomatis lanjut ke 002!
            Livewire::actingAs($admin)
                ->test(Index::class)
                ->call('openCreateModal')
                ->assertSee('Pratinjau Langsung Surat Refund (A4)')
                ->assertSet('signer_name', 'Siti Admin')
                ->assertSet('refund_number', '002/RFD/APA/XII/2026')
                ->set('unit_id', (string) $fixture['unit']->id)
                ->assertSet('buyer_name', 'Budi Santoso')
                ->assertSet('buyer_nik', '1471012345670001')
                ->assertSet('buyer_phone', '081234567890')
                // Total terdeteksi: DP 30jt + Cicilan 20jt + Booking Fee 5jt = 55.000.000
                ->assertSet('total_paid_amount', '55.000.000')
                ->set('deduction_amount', '5.000.000')
                ->set('refund_method', 'Transfer Bank')
                ->set('bank_name', 'BCA')
                ->set('account_number', '8877665544')
                ->set('account_holder', 'Budi Santoso')
                ->set('reason', 'Konsumen mengajukan pembatalan unit karena pindah domisili.')
                ->call('save')
                ->assertHasNoErrors()
                ->assertSet('showModal', false)
                ->assertSet('showViewerModal', true);

            $refund = UnitRefund::firstOrFail();
            $this->assertSame('002/RFD/APA/XII/2026', $refund->refund_number);
            $this->assertEquals(55000000.00, (float) $refund->total_paid_amount);
            $this->assertEquals(5000000.00, (float) $refund->deduction_amount);
            $this->assertEquals(50000000.00, (float) $refund->refund_amount);
            $this->assertSame('terjual', $refund->previous_unit_status);
            $this->assertSame('Siti Admin', $refund->signer_name);

            // 1. Unit otomatis kembali Tersedia
            $fixture['unit']->refresh();
            $this->assertSame('tersedia', $fixture['unit']->status);

            // 2. Booking ditandai refunded
            $fixture['booking']->refresh();
            $this->assertSame('refunded', $fixture['booking']->status);

            // 3. Cicilan ditandai dibatalkan dengan remaining balance = 0
            $fixture['installment']->refresh();
            $this->assertSame('dibatalkan', $fixture['installment']->status);
            $this->assertEquals(0.0, $fixture['installment']->remaining_balance);

            // 4. Kas Keluar tercatat otomatis di Arus Kas
            $cashflow = CashflowTransaction::where('reference_type', UnitRefund::class)
                ->where('reference_id', $refund->id)
                ->first();
            $this->assertNotNull($cashflow);
            $this->assertSame('keluar', $cashflow->type);
            $this->assertEquals(50000000.00, (float) $cashflow->amount);

            // 5. Surat Penawaran berikutnya di 2026 otomatis lanjut ke 003 (ikut menghitung Surat Refund!)
            $this->assertSame('003/SPH/APA/XII/2026', OfferLetter::generateDefaultLetterNumber('2026-12-07'));

            // 6. Awal tahun baru 2027 reset kembali ke 001!
            $this->assertSame('001/RFD/APA/I/2027', LetterNumberService::generate(LetterNumberService::CODE_REFUND, '2027-01-02'));

            // 7. Stream PDF Surat Refund sebagai Admin -> valid PDF
            $pdfResponse = $this->actingAs($admin)->get(route('unit-refunds.pdf', $refund->uuid));
            $pdfResponse->assertOk();
            $pdfResponse->assertHeader('content-type', 'application/pdf');
            $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());

            // 8. Verifikasi publik QR tanpa login
            auth()->logout();
            $verifyResponse = $this->get(route('verify.unit-refund', $refund->uuid));
            $verifyResponse->assertOk();
            $verifyResponse->assertSee('SURAT REFUND UNIT TERVERIFIKASI RESMI');
            $verifyResponse->assertSee('002/RFD/APA/XII/2026');
            $verifyResponse->assertSee('Budi Santoso');
            $verifyResponse->assertSee('RFD-A01');

            $this->get(route('verify.unit-refund', 'uuid-tidak-ada'))->assertNotFound();
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_edit_syncs_cashflow_and_only_super_admin_can_delete_refund_archive(): void
    {
        $founder = $this->createUserWithRole('founder');
        $admin = $this->createUserWithRole('admin');
        $fixture = $this->createSoldUnitFixture($founder);

        // Proses refund
        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('openCreateModal')
            ->set('unit_id', (string) $fixture['unit']->id)
            ->set('total_paid_amount', '40.000.000')
            ->set('deduction_amount', '0')
            ->set('reason', 'Batal beli')
            ->call('save')
            ->assertHasNoErrors();

        $refund = UnitRefund::firstOrFail();

        // Admin mengedit nominal potongan -> cashflow ikut tersinkron
        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('editRefund', $refund->id)
            ->set('deduction_amount', '4.000.000')
            ->call('save')
            ->assertHasNoErrors();

        $refund->refresh();
        $this->assertEquals(36000000.00, (float) $refund->refund_amount);

        $cf = CashflowTransaction::where('reference_type', UnitRefund::class)
            ->where('reference_id', $refund->id)
            ->firstOrFail();
        $this->assertEquals(36000000.00, (float) $cf->amount);

        // Admin biasa tidak bisa hapus arsip refund
        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('deleteRefund', $refund->id);
        $this->assertDatabaseHas('unit_refunds', ['id' => $refund->id]);

        // Founder bisa hapus arsip refund beserta kas keluarnya
        Livewire::actingAs($founder)
            ->test(Index::class)
            ->call('deleteRefund', $refund->id);
        $this->assertDatabaseMissing('unit_refunds', ['id' => $refund->id]);
        $this->assertDatabaseMissing('cashflow_transactions', [
            'reference_type' => UnitRefund::class,
            'reference_id' => $refund->id,
        ]);
    }

    public function test_unit_detail_shows_direct_refund_button_and_prefills_refund_modal(): void
    {
        $admin = $this->createUserWithRole('admin');
        $marketing = $this->createUserWithRole('marketing');
        $fixture = $this->createSoldUnitFixture($admin);
        $unit = $fixture['unit'];

        // Admin melihat tombol langsung "Refund Unit" pada halaman Detail Unit saat unit terjual/booked
        $this->actingAs($admin)
            ->get(route('units.show', $unit->id))
            ->assertOk()
            ->assertSee('Refund Unit')
            ->assertSee(route('unit-refunds.index', ['refundUnit' => $unit->id]));

        // Marketing tidak melihat tombol Refund Unit
        $this->actingAs($marketing)
            ->get(route('units.show', $unit->id))
            ->assertOk()
            ->assertDontSee(route('unit-refunds.index', ['refundUnit' => $unit->id]));

        // Mengakses /unit-refunds?refundUnit={id} otomatis membuka modal & prefill unit tersebut
        $this->actingAs($admin)
            ->get(route('unit-refunds.index', ['refundUnit' => $unit->id]))
            ->assertOk()
            ->assertSee('RFD-A01')
            ->assertSee('Budi Santoso')
            ->assertSee('Ganti Unit');

        // Test selectRefundUnit dan clearSelectedUnit pada searchable picker
        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('openCreateModal')
            ->call('selectRefundUnit', $unit->id)
            ->assertSet('unit_id', (string) $unit->id)
            ->assertSet('selected_unit_code', 'RFD-A01')
            ->assertSet('buyer_name', 'Budi Santoso')
            ->call('clearSelectedUnit')
            ->assertSet('unit_id', '')
            ->assertSet('selected_unit_code', '');
    }

    public function test_no_n_plus_one_queries_on_unit_accessors_cashflow_receipts_external_projects_and_project_show(): void
    {
        $founder = $this->createUserWithRole('founder');
        $project = Project::create([
            'name' => 'Proyek Perf Audit',
            'location' => 'Pekanbaru',
            'standard_land_area' => 120,
            'base_price' => 150000000,
            'excess_price_per_sqm' => 1000000,
            'created_by' => $founder->id,
        ]);

        // Buat 12 unit (sebagian tersedia, sebagian booked) + bookings + manual invoices + cashflow
        for ($i = 1; $i <= 12; $i++) {
            $u = Unit::create([
                'project_id' => $project->id,
                'code' => 'P-' . str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'category' => 'kavling',
                'type' => 'Standar',
                'land_area' => 120,
                'hpp' => 150000000,
                'final_selling_price' => 180000000,
                'status' => $i <= 6 ? 'tersedia' : 'booked',
                'created_by' => $founder->id,
            ]);

            if ($i > 6) {
                $b = Booking::create([
                    'project_id' => $project->id,
                    'unit_id' => $u->id,
                    'buyer_name' => 'Buyer ' . $i,
                    'buyer_phone' => '081200000' . $i,
                    'booking_type' => 'unit',
                    'booking_amount' => 5000000,
                    'dp_amount' => 10000000,
                    'booking_date' => '2026-12-01',
                    'status' => 'active',
                    'created_by' => $founder->id,
                ]);

                CashflowTransaction::create([
                    'project_id' => $project->id,
                    'type' => 'masuk',
                    'category' => 'lainnya',
                    'amount' => 5000000,
                    'transaction_date' => '2026-12-01',
                    'description' => 'Booking Unit ' . $u->code,
                    'reference_type' => Booking::class,
                    'reference_id' => $b->id,
                    'created_by' => $founder->id,
                ]);

                ManualInvoice::create([
                    'project_id' => $project->id,
                    'unit_id' => $u->id,
                    'recipient_name' => 'Buyer ' . $i,
                    'type' => 'masuk',
                    'category' => 'penjualan_unit',
                    'amount' => 2000000,
                    'invoice_date' => '2026-12-02',
                    'status' => 'lunas',
                    'created_by' => $founder->id,
                ]);
            }
        }

        // 1. Unit eager-loaded accessors (buyer_name, buyer_phone, has_expenses) = 0 query tambahan!
        $loadedUnits = Unit::with(['officialDocument', 'activeBooking', 'bookings', 'materialPurchases', 'payrolls'])
            ->where('project_id', $project->id)
            ->get();

        DB::flushQueryLog();
        DB::enableQueryLog();
        foreach ($loadedUnits as $lu) {
            $_ = $lu->buyer_name;
            $_ = $lu->buyer_phone;
            $_ = $lu->has_expenses;
        }
        $accessorQueries = count(DB::getQueryLog());
        DB::disableQueryLog();
        $this->assertSame(0, $accessorQueries, 'Unit accessors tidak boleh memicu query N+1 saat relasi sudah eager-loaded.');

        // 2. CashflowTransaction::preloadReferenceReceiptPaths menghilangkan N+1 pada receipt_photo_url
        $trxs = CashflowTransaction::where('project_id', $project->id)->get();
        CashflowTransaction::preloadReferenceReceiptPaths($trxs);

        DB::flushQueryLog();
        DB::enableQueryLog();
        foreach ($trxs as $trx) {
            $_ = $trx->receipt_photo_url;
            $_ = $trx->receipt_photo_url;
        }
        $cashflowAccessorQueries = count(DB::getQueryLog());
        DB::disableQueryLog();
        $this->assertSame(0, $cashflowAccessorQueries, 'CashflowTransaction::receipt_photo_url tidak boleh memicu N+1 setelah preload.');

        // 3. ExternalProject::withSum accessors = 0 query tambahan!
        for ($j = 1; $j <= 5; $j++) {
            $ep = ExternalProject::create([
                'name' => 'Proyek Luar ' . $j,
                'client_name' => 'Klien ' . $j,
                'location' => 'Pekanbaru',
                'contract_value' => 50000000,
                'status' => 'aktif',
                'created_by' => $founder->id,
            ]);
            ExternalProjectMaterial::create([
                'external_project_id' => $ep->id,
                'item_name' => 'Semen',
                'quantity' => 10,
                'unit_measure' => 'sak',
                'unit_price' => 70000,
                'total_price' => 700000,
                'purchase_date' => '2026-12-01',
                'created_by' => $founder->id,
            ]);
        }

        $extProjects = ExternalProject::withSum('materials', 'total_price')
            ->withSum('workerWages', 'amount')
            ->get();

        DB::flushQueryLog();
        DB::enableQueryLog();
        foreach ($extProjects as $ep) {
            $this->assertEquals(700000.0, $ep->total_material_cost);
            $this->assertEquals(0.0, $ep->total_wage_cost);
            $this->assertEquals(700000.0, $ep->total_expenses);
        }
        $extQueries = count(DB::getQueryLog());
        DB::disableQueryLog();
        $this->assertSame(0, $extQueries, 'ExternalProject accessors tidak boleh memicu N+1 saat withSum sudah dipakai.');

        // 4. Projects\Show render dengan 12 unit harus tetap hemat query (tidak ada 2xN query loop)
        DB::flushQueryLog();
        DB::enableQueryLog();
        Livewire::actingAs($founder)
            ->test(\App\Livewire\Projects\Show::class, ['id' => $project->id])
            ->assertOk();
        $projectShowQueries = count(DB::getQueryLog());
        DB::disableQueryLog();
        $this->assertLessThan(35, $projectShowQueries, "Projects\\Show mengeksekusi terlalu banyak query ({$projectShowQueries}).");
    }
}

