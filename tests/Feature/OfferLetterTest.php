<?php

namespace Tests\Feature;

use App\Livewire\OfferLetters\Index;
use App\Models\OfferLetter;
use App\Models\OfferLetterItem;
use App\Models\OfficialDocument;
use App\Models\PriceProposal;
use App\Models\Project;
use App\Models\Unit;
use App\Models\User;
use App\Models\Worker;
use App\Models\WorkerUnitPayroll;
use App\Services\LetterNumberService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class OfferLetterTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $role, array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'role' => $role,
            'is_active' => true,
        ], $overrides));
    }

    public function test_founder_can_access_offer_letters_and_standing_instruction_route_is_removed(): void
    {
        $founder = $this->createUserWithRole('founder', [
            'name' => 'Arief Hidayat',
            'position' => 'Direktur Utama PT. ATLANTIK PERKASA ABADI',
            'phone' => '0823 8953 2416',
        ]);

        $response = $this->actingAs($founder)->get(route('offer-letters.index'));
        $response->assertOk();
        $response->assertSee('Surat Penawaran');
        $response->assertDontSee('Surat Pemindahbukuan');

        // Menu & route pemindahbukuan lama harus sudah terhapus
        $this->actingAs($founder)->get('/standing-instructions')->assertNotFound();
    }

    public function test_non_founder_roles_are_forbidden_from_offer_letters_and_pdf(): void
    {
        $founder = $this->createUserWithRole('founder');
        $offer = OfferLetter::create([
            'letter_number' => '001/SPH/APA/XII/2026',
            'document_title' => 'PENAWARAN HARGA',
            'category' => 'kavling',
            'letter_city' => 'Pekanbaru',
            'letter_date' => '2026-12-05',
            'subject' => 'Penawaran Kavling',
            'recipient_name' => 'Bapak Budi',
            'opening_paragraph' => OfferLetter::defaultOpeningForCategory('kavling'),
            'closing_paragraph' => OfferLetter::defaultClosing(),
            'total_amount' => 120000000,
            'created_by' => $founder->id,
            'signer_name' => $founder->name,
            'signer_position' => 'Direktur Utama',
        ]);

        foreach (['admin', 'supervisor', 'finance', 'marketing', 'pengawas_project'] as $role) {
            $user = $this->createUserWithRole($role);

            $this->actingAs($user)
                ->get(route('offer-letters.index'))
                ->assertForbidden();

            $this->actingAs($user)
                ->get(route('offer-letters.pdf', $offer->uuid))
                ->assertForbidden();
        }
    }

    public function test_founder_can_create_offer_letter_with_auto_signer_category_defaults_and_dot_formatted_prices(): void
    {
        $founder = $this->createUserWithRole('founder', [
            'name' => 'Hendra Wijaya',
            'position' => 'Direktur Utama PT. ATLANTIK PERKASA ABADI',
            'phone' => '0812 7788 9900',
        ]);

        Livewire::actingAs($founder)
            ->test(Index::class)
            ->call('openCreateModal')
            ->assertSet('signer_name', 'Hendra Wijaya')
            ->assertSet('category', 'Kavling')
            ->call('selectCategoryPreset', 'Tanah untuk Perumahan')
            ->assertSet('subject', OfferLetter::defaultSubjectForCategory('Tanah untuk Perumahan'))
            ->assertSet('opening_paragraph', OfferLetter::defaultOpeningForCategory('Tanah untuk Perumahan'))
            ->set('recipient_name', 'Bapak H. Ahmad Syahroni')
            ->set('recipient_title', 'Pemilik Lahan')
            ->set('recipient_address', 'Jl. Garuda Sakti KM. 6, Pekanbaru')
            ->set('items.0.description', 'Tanah Pengembangan Perumahan Blok Utama')
            ->set('items.0.specification', 'SHM Induk | Luas 4.000 m²')
            ->set('items.0.price', '800.000.000')
            ->set('items.0.unit_label', '4.000 m²')
            ->call('addItem')
            ->set('items.1.description', 'Tanah Akses Jalan Utama')
            ->set('items.1.specification', 'SKGR | Luas 1.000 m²')
            ->set('items.1.price', '150.000.000')
            ->set('items.1.unit_label', '1.000 m²')
            ->set('notes', 'Penawaran berlaku 14 hari kerja.')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('showModal', false);

        $offer = OfferLetter::with('items')->first();
        $this->assertNotNull($offer);
        $this->assertSame('Tanah untuk Perumahan', $offer->category);
        $this->assertSame('Tanah untuk Perumahan', $offer->category_label);
        $this->assertSame('Hendra Wijaya', $offer->signer_name);
        $this->assertEquals(950000000.00, (float) $offer->total_amount);
        $this->assertCount(2, $offer->items);
        $this->assertEquals(800000000.00, (float) $offer->items[0]->price);
        $this->assertEquals(150000000.00, (float) $offer->items[1]->price);
    }

    public function test_quick_pick_unit_populates_item_row_automatically(): void
    {
        $founder = $this->createUserWithRole('founder');
        $project = Project::create([
            'name' => 'Griya Atlantik Residence',
            'location' => 'Pekanbaru',
            'standard_land_area' => 120,
            'base_price' => 200000000,
            'excess_price_per_sqm' => 1500000,
            'created_by' => $founder->id,
        ]);

        $unit = Unit::create([
            'project_id' => $project->id,
            'code' => 'A-01',
            'category' => 'kavling',
            'type' => '45/150',
            'land_width' => 10,
            'land_length' => 15,
            'land_area' => 150,
            'building_area' => 45,
            'hpp' => 245000000,
            'final_selling_price' => 275000000,
            'status' => 'tersedia',
            'created_by' => $founder->id,
        ]);

        Livewire::actingAs($founder)
            ->test(Index::class)
            ->call('openCreateModal')
            ->set('selected_unit_id', (string) $unit->id)
            ->call('addUnitAsItem')
            ->assertSet('selected_unit_id', '')
            ->assertSet('items.0.unit_id', $unit->id)
            ->assertSet('items.0.price', '275.000.000')
            ->assertSet('items.0.unit_label', '1 Unit');
    }

    public function test_edit_duplicate_filter_and_delete_offer_letter(): void
    {
        $founder = $this->createUserWithRole('founder');
        $offer = OfferLetter::create([
            'letter_number' => '010/SPH/APA/XII/2026',
            'document_title' => 'PENAWARAN HARGA',
            'category' => 'tanah_kavling',
            'letter_city' => 'Pekanbaru',
            'letter_date' => '2026-12-05',
            'subject' => 'Penawaran Tanah untuk Kavling',
            'recipient_name' => 'Ibu Siti Aminah',
            'opening_paragraph' => OfferLetter::defaultOpeningForCategory('tanah_kavling'),
            'closing_paragraph' => OfferLetter::defaultClosing(),
            'show_total_row' => true,
            'total_amount' => 300000000,
            'created_by' => $founder->id,
            'signer_name' => $founder->name,
            'signer_position' => 'Direktur',
        ]);
        $offer->items()->create([
            'sort_order' => 1,
            'description' => 'Lahan Kavling Jl. Rimbo Panjang',
            'price' => 300000000,
            'unit_label' => '2.000 m²',
        ]);

        // Edit
        Livewire::actingAs($founder)
            ->test(Index::class)
            ->call('editOffer', $offer->id)
            ->assertSet('items.0.price', '300.000.000')
            ->set('items.0.price', '350.000.000')
            ->set('show_total_row', false)
            ->call('save')
            ->assertHasNoErrors();

        $offer->refresh();
        $this->assertEquals(350000000.00, (float) $offer->total_amount);
        $this->assertFalse($offer->show_total_row);

        // Duplikat
        Livewire::actingAs($founder)
            ->test(Index::class)
            ->call('duplicateOffer', $offer->id)
            ->assertSet('editingId', null)
            ->set('recipient_name', 'Bapak Ridwan')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(2, OfferLetter::count());

        // Filter kategori & pencarian
        Livewire::actingAs($founder)
            ->test(Index::class)
            ->set('categoryFilter', 'tanah_kavling')
            ->set('search', 'Ridwan')
            ->assertSee('Bapak Ridwan')
            ->assertDontSee('Ibu Siti Aminah');

        // Hapus & pastikan items terhapus cascade
        Livewire::actingAs($founder)
            ->test(Index::class)
            ->call('deleteOffer', $offer->id);

        $this->assertDatabaseMissing('offer_letters', ['id' => $offer->id]);
        $this->assertSame(1, OfferLetterItem::count());
    }

    public function test_pdf_streaming_and_public_qr_verification_page(): void
    {
        $founder = $this->createUserWithRole('founder', [
            'name' => 'Arief Hidayat',
            'position' => 'Direktur Utama PT. ATLANTIK PERKASA ABADI',
        ]);

        $offer = OfferLetter::create([
            'letter_number' => '025/SPH/APA/XII/2026',
            'document_title' => 'PENAWARAN HARGA',
            'category' => 'kavling',
            'letter_city' => 'Pekanbaru',
            'letter_date' => '2026-12-05',
            'attachment' => '1 Berkas Brosur',
            'subject' => 'Penawaran Harga Unit Kavling Blok B',
            'recipient_name' => 'PT. Mitra Sejahtera',
            'recipient_title' => 'Divisi Pengadaan Aset',
            'recipient_address' => 'Jl. Sudirman No. 88, Pekanbaru',
            'opening_paragraph' => OfferLetter::defaultOpeningForCategory('kavling'),
            'closing_paragraph' => OfferLetter::defaultClosing(),
            'show_total_row' => true,
            'total_amount' => 450000000,
            'created_by' => $founder->id,
            'signer_name' => $founder->name,
            'signer_position' => $founder->position,
        ]);

        $offer->items()->create([
            'sort_order' => 1,
            'description' => 'Kavling Siap Bangun Blok B-05',
            'specification' => 'SHM | Luas 200 m²',
            'price' => 450000000,
            'unit_label' => '1 Unit',
        ]);

        // Stream PDF sebagai Founder
        $pdfResponse = $this->actingAs($founder)
            ->get(route('offer-letters.pdf', $offer->uuid));

        $pdfResponse->assertOk();
        $pdfResponse->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());

        // Verifikasi QR publik tanpa login (guest)
        auth()->logout();
        $verifyResponse = $this->get(route('verify.offer-letter', $offer->uuid));
        $verifyResponse->assertOk();
        $verifyResponse->assertSee('SURAT PENAWARAN TERVERIFIKASI RESMI');
        $verifyResponse->assertSee('025/SPH/APA/XII/2026');
        $verifyResponse->assertSee('PT. Mitra Sejahtera');
        $verifyResponse->assertSee('Kavling Siap Bangun Blok B-05');

        // UUID tidak valid -> 404
        $this->get(route('verify.offer-letter', 'invalid-uuid-123'))->assertNotFound();
    }

    public function test_letter_number_is_auto_generated_without_collision_and_live_preview_renders(): void
    {
        $founder = $this->createUserWithRole('founder', [
            'name' => 'Arief Hidayat',
            'position' => 'Direktur Utama PT. ATLANTIK PERKASA ABADI',
        ]);

        // Cek pratinjau langsung muncul saat modal dibuka & nomor otomatis mengikuti tanggal surat
        Livewire::actingAs($founder)
            ->test(Index::class)
            ->call('openCreateModal')
            ->assertSee('Pratinjau Langsung Surat (A4)')
            ->assertSee('Ditandatangani Secara Digital')
            ->set('letter_date', '2026-03-15')
            ->assertSet('letter_number', '001/SPH/APA/III/2026')
            ->set('recipient_name', 'Bapak Pertama')
            ->set('items.0.description', 'Kavling A-01')
            ->set('items.0.price', '100.000.000')
            ->call('save')
            ->assertHasNoErrors();

        $first = OfferLetter::firstOrFail();
        $this->assertSame('001/SPH/APA/III/2026', $first->letter_number);

        // Buat surat kedua di tahun yang sama -> otomatis 002
        Livewire::actingAs($founder)
            ->test(Index::class)
            ->call('openCreateModal')
            ->set('letter_date', '2026-04-10')
            ->assertSet('letter_number', '002/SPH/APA/IV/2026')
            ->set('recipient_name', 'Bapak Kedua')
            ->set('items.0.description', 'Kavling A-02')
            ->set('items.0.price', '125.000.000')
            ->call('save')
            ->assertHasNoErrors();

        $second = OfferLetter::orderByDesc('id')->firstOrFail();
        $this->assertSame('002/SPH/APA/IV/2026', $second->letter_number);

        // Hapus surat 001 -> surat berikutnya harus otomatis 003 (tidak bentrok dengan 002)
        $first->delete();

        $this->assertSame('003/SPH/APA/V/2026', OfferLetter::generateDefaultLetterNumber('2026-05-01'));
    }

    public function test_founder_can_enter_custom_free_text_category_and_filter_by_it(): void
    {
        $founder = $this->createUserWithRole('founder');

        Livewire::actingAs($founder)
            ->test(Index::class)
            ->call('openCreateModal')
            ->set('category', 'Tanah Perkebunan Sawit')
            ->assertSet('subject', 'Pengajuan Penawaran Harga Tanah Perkebunan Sawit')
            ->set('recipient_name', 'H. Sulaiman')
            ->set('items.0.description', 'Lahan Kebun Sawit Produktif 10 Ha')
            ->set('items.0.price', '2.500.000.000')
            ->set('items.0.unit_label', '10 Hektar')
            ->call('save')
            ->assertHasNoErrors();

        $offer = OfferLetter::firstOrFail();
        $this->assertSame('Tanah Perkebunan Sawit', $offer->category);
        $this->assertSame('Tanah Perkebunan Sawit', $offer->category_label);

        Livewire::actingAs($founder)
            ->test(Index::class)
            ->set('categoryFilter', 'Tanah Perkebunan Sawit')
            ->assertSee('Tanah Perkebunan Sawit')
            ->assertSee('H. Sulaiman');

        // Verifikasi publik juga menampilkan kategori kustom apa adanya
        auth()->logout();
        $this->get(route('verify.offer-letter', $offer->uuid))
            ->assertOk()
            ->assertSee('Tanah Perkebunan Sawit');
    }

    public function test_unified_letter_number_continues_across_all_system_letters_and_resets_every_new_year(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 5, 10, 0, 0));

        try {
            $founder = $this->createUserWithRole('founder');
            $project = Project::create([
                'name' => 'Griya Atlantik Terpadu',
                'location' => 'Pekanbaru',
                'standard_land_area' => 120,
                'base_price' => 200000000,
                'excess_price_per_sqm' => 1500000,
                'created_by' => $founder->id,
            ]);

            $unit1 = Unit::create([
                'project_id' => $project->id,
                'code' => 'U-01',
                'category' => 'kavling',
                'type' => 'Standar',
                'land_area' => 120,
                'hpp' => 150000000,
                'final_selling_price' => 200000000,
                'status' => 'terjual',
                'created_by' => $founder->id,
            ]);
            $unit2 = Unit::create([
                'project_id' => $project->id,
                'code' => 'U-02',
                'category' => 'kavling',
                'type' => 'Standar',
                'land_area' => 120,
                'hpp' => 150000000,
                'final_selling_price' => 200000000,
                'status' => 'terjual',
                'created_by' => $founder->id,
            ]);

            $proposal1 = PriceProposal::create([
                'unit_id' => $unit1->id,
                'hpp_price' => 150000000,
                'proposed_price' => 200000000,
                'margin' => 50000000,
                'proposed_by' => $founder->id,
                'status' => 'disetujui',
            ]);
            $proposal2 = PriceProposal::create([
                'unit_id' => $unit2->id,
                'hpp_price' => 150000000,
                'proposed_price' => 200000000,
                'margin' => 50000000,
                'proposed_by' => $founder->id,
                'status' => 'disetujui',
            ]);

            // 2 surat SPP lama pada tahun 2026
            OfficialDocument::create([
                'unit_id' => $unit1->id,
                'price_proposal_id' => $proposal1->id,
                'document_number' => 'SPP/LAMA/2026/05/001',
                'buyer_name' => 'Pembeli Lama 1',
                'buyer_contact' => '0811111111',
                'buyer_address' => 'Pekanbaru',
                'issued_by' => $founder->id,
                'issued_at' => Carbon::create(2026, 5, 10),
            ]);
            OfficialDocument::create([
                'unit_id' => $unit2->id,
                'price_proposal_id' => $proposal2->id,
                'document_number' => 'SPP/LAMA/2026/06/002',
                'buyer_name' => 'Pembeli Lama 2',
                'buyer_contact' => '0822222222',
                'buyer_address' => 'Pekanbaru',
                'issued_by' => $founder->id,
                'issued_at' => Carbon::create(2026, 6, 12),
            ]);

            // 1 surat SPK pada tahun 2026 -> otomatis mendapat nomor urut 003
            $worker = Worker::create([
                'name' => 'Mandor Jono',
                'type' => 'mandor',
                'specialty' => 'Bangunan',
                'status' => 'active',
            ]);
            $spk2026 = WorkerUnitPayroll::create([
                'worker_id' => $worker->id,
                'project_id' => $project->id,
                'unit_id' => $unit1->id,
                'agreed_salary' => 15000000,
                'paid_amount' => 0,
                'payment_frequency' => 'mingguan',
                'status' => 'berjalan',
                'created_by' => $founder->id,
            ]);
            $this->assertSame('003/SPK/APA/XII/2026', $spk2026->spk_number);

            // Surat Penawaran baru di 2026 -> TIDAK mulai dari 001, melainkan melanjutkan ke 004
            Livewire::actingAs($founder)
                ->test(Index::class)
                ->call('openCreateModal')
                ->assertSet('letter_number', '004/SPH/APA/XII/2026')
                ->set('recipient_name', 'Bapak Calon Pembeli')
                ->set('items.0.description', 'Tanah Perumahan')
                ->set('items.0.price', '500.000.000')
                ->call('save')
                ->assertHasNoErrors();

            $offer2026 = OfferLetter::latest('id')->firstOrFail();
            $this->assertSame('004/SPH/APA/XII/2026', $offer2026->letter_number);

            // SPP baru di 2026 -> otomatis melanjutkan ke 005 & SPJB-nya memakai urutan 005
            $spp2026 = OfficialDocument::create([
                'unit_id' => $unit1->id,
                'price_proposal_id' => $proposal1->id,
                'buyer_name' => 'Pembeli Baru 2026',
                'buyer_contact' => '0833333333',
                'buyer_address' => 'Pekanbaru',
                'issued_by' => $founder->id,
                'issued_at' => Carbon::create(2026, 12, 6),
            ]);
            $this->assertSame('005/SPP/APA/XII/2026', $spp2026->document_number);
            $this->assertSame('005/SPJB/APA/XII/2026', LetterNumberService::deriveSpjbNumber($spp2026));

            // AWAL TAHUN BARU 2027 -> seluruh surat reset kembali ke 001!
            Carbon::setTestNow(Carbon::create(2027, 1, 2, 9, 0, 0));

            $offer2027 = OfferLetter::create([
                'document_title' => 'PENAWARAN HARGA',
                'category' => 'Kavling',
                'letter_city' => 'Pekanbaru',
                'letter_date' => '2027-01-02',
                'subject' => 'Penawaran Awal Tahun 2027',
                'recipient_name' => 'Bapak Tahun Baru',
                'opening_paragraph' => OfferLetter::defaultOpeningForCategory('Kavling'),
                'closing_paragraph' => OfferLetter::defaultClosing(),
                'total_amount' => 150000000,
                'created_by' => $founder->id,
                'signer_name' => $founder->name,
                'signer_position' => 'Direktur Utama',
            ]);
            $this->assertSame('001/SPH/APA/I/2027', $offer2027->letter_number);

            $spp2027 = OfficialDocument::create([
                'unit_id' => $unit2->id,
                'price_proposal_id' => $proposal2->id,
                'buyer_name' => 'Pembeli Awal 2027',
                'buyer_contact' => '0844444444',
                'buyer_address' => 'Pekanbaru',
                'issued_by' => $founder->id,
                'issued_at' => Carbon::create(2027, 1, 3),
            ]);
            $this->assertSame('002/SPP/APA/I/2027', $spp2027->document_number);

            $spk2027 = WorkerUnitPayroll::create([
                'worker_id' => $worker->id,
                'project_id' => $project->id,
                'unit_id' => $unit2->id,
                'agreed_salary' => 20000000,
                'paid_amount' => 0,
                'payment_frequency' => 'mingguan',
                'status' => 'berjalan',
                'created_by' => $founder->id,
            ]);
            $this->assertSame('003/SPK/APA/I/2027', $spk2027->spk_number);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_offer_letter_template_and_preview_omit_company_address_and_phone(): void
    {
        $founder = $this->createUserWithRole('founder', [
            'name' => 'Arief Hidayat',
            'position' => 'Direktur Utama PT. ATLANTIK PERKASA ABADI',
        ]);

        // Live preview pada modal tidak menampilkan alamat perusahaan maupun nomor HP
        Livewire::actingAs($founder)
            ->test(Index::class)
            ->call('openCreateModal')
            ->assertDontSee(OfferLetter::DEFAULT_COMPANY_ADDRESS)
            ->assertDontSee(OfferLetter::DEFAULT_COMPANY_CONTACT)
            ->assertDontSee('0823 8953 2416')
            ->assertDontSee('0857 6254 2393');

        $offer = OfferLetter::create([
            'document_title' => 'PENAWARAN HARGA',
            'category' => 'Tanah untuk Perumahan',
            'letter_city' => 'Pekanbaru',
            'letter_date' => '2026-12-06',
            'subject' => 'Penawaran Tanpa Alamat dan HP di Kop/Footer',
            'recipient_name' => 'Bapak Andi',
            'opening_paragraph' => OfferLetter::defaultOpeningForCategory('Tanah untuk Perumahan'),
            'closing_paragraph' => OfferLetter::defaultClosing(),
            'total_amount' => 300000000,
            'created_by' => $founder->id,
            'signer_name' => $founder->name,
            'signer_position' => $founder->position,
        ]);
        $offer->items()->create([
            'sort_order' => 1,
            'description' => 'Lahan Perumahan',
            'price' => 300000000,
            'unit_label' => '1.500 m²',
        ]);

        $html = view('offer_letters.pdf', [
            'offer' => $offer->load('items'),
            'totalAmount' => 300000000,
            'terbilang' => 'Tiga Ratus Juta Rupiah',
            'logoDataUri' => '',
            'verifyUrl' => route('verify.offer-letter', $offer->uuid),
            'qrCodeUrl' => '',
        ])->render();

        $this->assertStringNotContainsString(OfferLetter::DEFAULT_COMPANY_ADDRESS, $html);
        $this->assertStringNotContainsString(OfferLetter::DEFAULT_COMPANY_CONTACT, $html);
        $this->assertStringNotContainsString('0823 8953 2416', $html);
        $this->assertStringNotContainsString('0857 6254 2393', $html);
        $this->assertStringContainsString(OfferLetter::DEFAULT_COMPANY_NAME, $html);
    }
}
