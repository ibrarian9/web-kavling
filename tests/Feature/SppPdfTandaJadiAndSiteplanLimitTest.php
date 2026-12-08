<?php

use App\Livewire\Units\Index as UnitsIndex;
use App\Models\OfficialDocument;
use App\Models\Project;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Role::firstOrCreate(['name' => 'founder', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);

    $this->founder = User::create([
        'name' => 'Founder Utama',
        'email' => 'founder_spp_test@example.com',
        'password' => bcrypt('password'),
        'role' => 'founder',
        'is_active' => true,
    ]);
    $this->founder->assignRole('founder');

    $this->project = Project::create([
        'name' => 'Perumahan Harmoni SPP',
        'location' => 'Pekanbaru',
        'standard_land_area' => 100,
        'excess_price_per_sqm' => 500000,
        'base_price' => 150000000,
        'status' => 'aktif',
        'created_by' => $this->founder->id,
    ]);
});

test('spp pdf displays Tanda Jadi instead of Invoice', function () {
    $unit = Unit::create([
        'project_id' => $this->project->id,
        'code' => 'SPP-01',
        'type' => 'rumah',
        'category' => 'rumah',
        'land_area' => 100,
        'hpp' => 100000000,
        'final_selling_price' => 200000000,
        'status' => 'terjual',
        'created_by' => $this->founder->id,
    ]);

    $proposal = \App\Models\PriceProposal::create([
        'unit_id' => $unit->id,
        'hpp_price' => 100000000,
        'proposed_price' => 200000000,
        'margin' => 100000000,
        'proposed_by' => $this->founder->id,
        'status' => 'disetujui',
    ]);

    $doc = OfficialDocument::create([
        'unit_id' => $unit->id,
        'price_proposal_id' => $proposal->id,
        'document_number' => 'SPP/TJ-001/2026',
        'buyer_name' => 'Pembeli Tanda Jadi',
        'buyer_address' => 'Jl. Mawar No. 10',
        'buyer_contact' => '08123456789',
        'issued_by' => $this->founder->id,
        'issued_at' => now(),
    ]);

    // Stream PDF endpoint
    $response = $this->actingAs($this->founder)->get(route('documents.stream', $doc->id));
    $response->assertStatus(200);
    $response->assertHeader('content-type', 'application/pdf');

    // View content test
    $view = view('documents.pdf', [
        'doc' => $doc,
        'unit' => $unit,
        'project' => $this->project,
        'proposal' => null,
        'verifyUrl' => route('verify.document', [
            'id' => $doc->id,
            't' => \App\Support\VerificationToken::make('official-document', $doc->id),
        ]),
        'qrCodeUrl' => 'data:image/svg+xml;base64,dummy',
    ])->render();

    expect($view)->toContain('SURAT TANDA JADI PEMBAYARAN & PEMESANAN PROPERTI')
        ->toContain('Surat Tanda Jadi Pembayaran & Pemesanan Properti ini diterbitkan secara otomatis')
        ->toContain('Keabsahan surat tanda jadi ini terjamin secara digital')
        ->toContain('Scan QR Cek Keabsahan Surat Tanda Jadi')
        ->not->toContain('INVOICE PEMBAYARAN & PEMESANAN PROPERTI')
        ->not->toContain('Keabsahan invoice ini terjamin secara digital');

    // Public verification page test (unsigned rejected, signed passes)
    $this->get(route('verify.document', $doc->id))->assertStatus(404);
    $verifyResponse = $this->get(route('verify.document', [
        'id' => $doc->id,
        't' => \App\Support\VerificationToken::make('official-document', $doc->id),
    ]));
    $verifyResponse->assertStatus(200)
        ->assertSee('SURAT TANDA JADI PEMBAYARAN TERVERIFIKASI RESMI & ASLI', false)
        ->assertDontSee('INVOICE PEMBAYARAN TERVERIFIKASI RESMI & ASLI');
});

test('units index siteplan visual view mode limits data to 24 units and supports pagination', function () {
    // Create 30 units
    for ($i = 1; $i <= 30; $i++) {
        Unit::create([
            'project_id' => $this->project->id,
            'code' => sprintf('U-%02d', $i),
            'type' => 'kavling',
            'category' => 'kavling',
            'land_area' => 100,
            'hpp' => 80000000,
            'status' => 'tersedia',
            'created_by' => $this->founder->id,
        ]);
    }

    $component = Livewire::actingAs($this->founder)
        ->test(UnitsIndex::class)
        ->set('viewMode', 'siteplan');

    // Sentence banner should be removed
    $component->assertDontSee('Tampilan Site Plan Visual')
        ->assertDontSee('Dibatasi 20 unit')
        ->assertDontSee('Dibatasi 24 unit');

    // Page 1: First 24 units should be visible (U-01 through U-24)
    $component->assertSee('Unit U-01')
        ->assertSee('Unit U-24')
        ->assertDontSee('Unit U-25')
        ->assertDontSee('Unit U-30');

    // Navigate to Page 2
    $component->call('nextPage')
        ->assertSee('Unit U-25')
        ->assertSee('Unit U-30')
        ->assertDontSee('Unit U-01')
        ->assertDontSee('Unit U-24');
});
