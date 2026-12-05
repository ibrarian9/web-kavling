<?php

use App\Livewire\StandingInstructions\Index as StandingInstructionsIndex;
use App\Models\Booking;
use App\Models\OfficialDocument;
use App\Models\PriceProposal;
use App\Models\Project;
use App\Models\StandingInstruction;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    foreach (['founder', 'admin', 'supervisor', 'finance', 'marketing', 'pengawas_project'] as $role) {
        Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
    }

    $this->founder = User::create([
        'name' => 'Marwansyah Putra',
        'email' => 'founder_si_test@example.com',
        'password' => bcrypt('password'),
        'role' => 'founder',
        'position' => 'Direktur PT. ATLANTIK PERKASA ABADI',
        'address' => 'Jl. Harapan Raya Kunto Darusalam Pekanbaru - Riau',
        'is_active' => true,
    ]);
    $this->founder->assignRole('founder');

    $this->project = Project::create([
        'name' => 'Perumahan Atlantik Residence',
        'location' => 'Pekanbaru',
        'standard_land_area' => 100,
        'excess_price_per_sqm' => 500000,
        'base_price' => 150000000,
        'status' => 'aktif',
        'created_by' => $this->founder->id,
    ]);
});

test('only founder can access standing instructions menu and pdf route', function () {
    $si = StandingInstruction::create([
        'letter_number' => '001/APA/BTNS/XII/2026',
        'letter_city' => 'Pekanbaru',
        'letter_date' => '2026-12-05',
        'created_by' => $this->founder->id,
        'signer_name' => $this->founder->name,
        'signer_position' => $this->founder->position,
        'signer_address' => $this->founder->address,
        'total_amount' => 60000000,
        'paragraph_amount' => 60000000,
    ]);
    $si->items()->create([
        'sort_order' => 1,
        'consumer_name' => 'FRISON BOBY SIMANJUNTAK',
        'block_number' => '00-07',
        'shm_imb_number' => '-',
        'transfer_amount' => 60000000,
    ]);

    // Founder gets 200 on index & PDF and sees Indonesian sidebar link
    $this->actingAs($this->founder)
        ->get(route('standing-instructions.index'))
        ->assertStatus(200)
        ->assertSee('Surat Pemindahbukuan');

    $this->actingAs($this->founder)
        ->get(route('standing-instructions.pdf', $si->uuid))
        ->assertStatus(200)
        ->assertHeader('content-type', 'application/pdf');

    // Non-founder roles must receive 403 on index and PDF and must not see link on dashboard
    foreach (['admin', 'supervisor', 'finance', 'marketing', 'pengawas_project'] as $roleName) {
        $otherUser = User::create([
            'name' => 'User ' . ucfirst($roleName),
            'email' => "user_{$roleName}_si@example.com",
            'password' => bcrypt('password'),
            'role' => $roleName,
            'is_active' => true,
        ]);
        $otherUser->assignRole($roleName);

        $this->actingAs($otherUser)
            ->get(route('standing-instructions.index'))
            ->assertStatus(403);

        $this->actingAs($otherUser)
            ->get(route('standing-instructions.pdf', $si->uuid))
            ->assertStatus(403);

        $this->actingAs($otherUser)
            ->get(route('dashboard'))
            ->assertDontSee(route('standing-instructions.index'));
    }
});

test('founder creates standing instruction with signer automatically populated from login and auto total sync', function () {
    $unit = Unit::create([
        'project_id' => $this->project->id,
        'code' => 'PP-01',
        'type' => 'rumah',
        'category' => 'rumah',
        'land_area' => 100,
        'hpp' => 120000000,
        'final_selling_price' => 180000000,
        'status' => 'terjual',
        'created_by' => $this->founder->id,
    ]);

    $proposal = PriceProposal::create([
        'unit_id' => $unit->id,
        'hpp_price' => 120000000,
        'proposed_price' => 180000000,
        'margin' => 60000000,
        'proposed_by' => $this->founder->id,
        'status' => 'disetujui',
    ]);

    OfficialDocument::create([
        'unit_id' => $unit->id,
        'price_proposal_id' => $proposal->id,
        'document_number' => 'SPP/PP-01/2026',
        'buyer_name' => 'SUTRISNO ADI PUTRA SIRAIT',
        'buyer_address' => 'Pekanbaru',
        'buyer_contact' => '08123456789',
        'issued_by' => $this->founder->id,
        'issued_at' => now(),
    ]);

    Livewire::actingAs($this->founder)
        ->test(StandingInstructionsIndex::class)
        ->call('openCreateModal')
        ->assertSet('signer_name', 'Marwansyah Putra')
        ->assertSet('signer_position', 'Direktur PT. ATLANTIK PERKASA ABADI')
        ->assertSet('signer_address', 'Jl. Harapan Raya Kunto Darusalam Pekanbaru - Riau')
        // Quick pick from existing unit (replaces blank row)
        ->set('selected_unit_id', (string) $unit->id)
        ->call('addUnitAsItem')
        ->assertSet('items.0.consumer_name', 'SUTRISNO ADI PUTRA SIRAIT')
        ->assertSet('items.0.block_number', 'PP-01')
        ->set('items.0.transfer_amount', '60.000.000')
        // Add manual second consumer
        ->call('addItem')
        ->set('items.1.consumer_name', 'FRISON BOBY SIMANJUNTAK')
        ->set('items.1.block_number', '00-07')
        ->set('items.1.shm_imb_number', 'SHM-1234')
        ->set('items.1.transfer_amount', '60000000')
        ->set('letter_number', '005/APA/BTNS/XII/2026')
        ->set('letter_date', '2026-12-05')
        ->call('save')
        ->assertHasNoErrors();

    $record = StandingInstruction::with('items')->where('letter_number', '005/APA/BTNS/XII/2026')->first();
    expect($record)->not->toBeNull();
    expect($record->created_by)->toBe($this->founder->id);
    expect($record->signer_name)->toBe('Marwansyah Putra');
    expect($record->signer_position)->toBe('Direktur PT. ATLANTIK PERKASA ABADI');
    expect($record->signer_address)->toBe('Jl. Harapan Raya Kunto Darusalam Pekanbaru - Riau');
    expect((float) $record->total_amount)->toBe(120000000.0);
    expect((float) $record->paragraph_amount)->toBe(120000000.0);
    expect($record->use_custom_paragraph_amount)->toBeFalse();
    expect($record->items)->toHaveCount(2);
    expect($record->items[0]->unit_id)->toBe($unit->id);
    expect($record->items[1]->shm_imb_number)->toBe('SHM-1234');

    // Render PDF view and verify contents match letterhead, signer, terbilang, consumer table, and QR code
    $html = view('standing_instructions.pdf', [
        'instruction' => $record,
        'totalAmount' => 120000000.0,
        'effectiveParagraphAmount' => 120000000.0,
        'paragraphTerbilang' => \App\Support\TerbilangHelper::rupiah(120000000),
        'logoDataUri' => 'data:image/svg+xml;base64,dummy',
        'verifyUrl' => route('verify.standing-instruction', $record->uuid),
        'qrCodeUrl' => 'data:image/svg+xml;base64,dummyqr',
    ])->render();

    expect($html)
        ->toContain('PT. ATLANTIK PERKASA ABADI')
        ->toContain('DEVELOPER &amp; GENERAL TRADING')
        ->toContain('STANDING INSTRUCTION')
        ->toContain('005/APA/BTNS/XII/2026')
        ->toContain('MARWANSYAH PUTRA')
        ->toContain('Seratus Dua Puluh Juta Rupiah')
        ->toContain('SUTRISNO ADI PUTRA SIRAIT')
        ->toContain('FRISON BOBY SIMANJUNTAK')
        ->toContain('SHM-1234')
        ->toContain('Rp. 120.000.000,-')
        ->toContain('SYAFARUDDIN HARAHAP')
        ->toContain('Scan QR Cek Keabsahan')
        ->toContain('Surat Terverifikasi Sah')
        ->toContain('data:image/svg+xml;base64,dummyqr');

    // Public QR verification route works WITHOUT login (guest access)
    $this->get(route('verify.standing-instruction', $record->uuid))
        ->assertStatus(200)
        ->assertSee('SURAT PEMINDAHBUKUAN TERVERIFIKASI RESMI & SAH')
        ->assertSee('005/APA/BTNS/XII/2026')
        ->assertSee('MARWANSYAH PUTRA')
        ->assertSee('SUTRISNO ADI PUTRA SIRAIT')
        ->assertSee('FRISON BOBY SIMANJUNTAK')
        ->assertSee('120.000.000');

    // Non-existent UUID returns 404
    $this->get(route('verify.standing-instruction', '00000000-0000-0000-0000-000000000000'))
        ->assertStatus(404);
});

test('standing instruction supports custom manual paragraph amount override, edit, duplicate, search, and delete', function () {
    Livewire::actingAs($this->founder)
        ->test(StandingInstructionsIndex::class)
        ->call('openCreateModal')
        ->set('letter_number', '010/APA/BTNS/VI/2025')
        ->set('letter_date', '2025-06-15')
        ->set('use_custom_paragraph_amount', true)
        ->set('paragraph_amount', '60000000')
        ->set('items.0.consumer_name', 'ARMALINA')
        ->set('items.0.block_number', '00-6')
        ->set('items.0.transfer_amount', '60000000')
        ->call('addItem')
        ->set('items.1.consumer_name', 'SAHARUDIN')
        ->set('items.1.block_number', '00-05')
        ->set('items.1.transfer_amount', '60000000')
        ->call('save')
        ->assertHasNoErrors();

    $record = StandingInstruction::with('items')->where('letter_number', '010/APA/BTNS/VI/2025')->firstOrFail();
    expect($record->use_custom_paragraph_amount)->toBeTrue();
    expect((float) $record->paragraph_amount)->toBe(60000000.0);
    expect((float) $record->total_amount)->toBe(120000000.0);
    expect($record->effective_paragraph_amount)->toBe(60000000.0);

    // Search by consumer name
    Livewire::actingAs($this->founder)
        ->test(StandingInstructionsIndex::class)
        ->set('search', 'ARMALINA')
        ->assertSee('010/APA/BTNS/VI/2025')
        ->set('search', 'TIDAK_ADA_XYZ')
        ->assertDontSee('010/APA/BTNS/VI/2025');

    // Edit record loads dot-formatted amounts and saves updated dot-formatted amounts
    Livewire::actingAs($this->founder)
        ->test(StandingInstructionsIndex::class)
        ->call('editInstruction', $record->id)
        ->assertSet('editingId', $record->id)
        ->assertSet('items.0.transfer_amount', '60.000.000')
        ->assertSet('paragraph_amount', '60.000.000')
        ->set('items.0.shm_imb_number', 'SHM-999')
        ->set('items.1.transfer_amount', '1.250.500')
        ->call('save')
        ->assertHasNoErrors();

    expect($record->fresh()->items->first()->shm_imb_number)->toBe('SHM-999');
    expect((float) $record->fresh()->total_amount)->toBe(61250500.0);

    // Duplicate record opens create modal with fresh signer from login
    Livewire::actingAs($this->founder)
        ->test(StandingInstructionsIndex::class)
        ->call('duplicateInstruction', $record->id)
        ->assertSet('editingId', null)
        ->assertSet('showModal', true)
        ->assertSet('source_account_number', $record->source_account_number)
        ->assertSet('signer_name', 'Marwansyah Putra');

    // Delete record cascades items
    Livewire::actingAs($this->founder)
        ->test(StandingInstructionsIndex::class)
        ->call('deleteInstruction', $record->id);

    expect(StandingInstruction::find($record->id))->toBeNull();
    expect(\App\Models\StandingInstructionItem::where('standing_instruction_id', $record->id)->count())->toBe(0);
});

