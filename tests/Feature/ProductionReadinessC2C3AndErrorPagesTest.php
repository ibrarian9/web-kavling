<?php

use App\Livewire\FieldExpenses\Index as FieldExpensesIndex;
use App\Livewire\Units\Show as UnitsShow;
use App\Livewire\Users\Index as UsersIndex;
use App\Livewire\Workers\Index as WorkersIndex;
use App\Models\Project;
use App\Models\Unit;
use App\Models\User;
use App\Models\WeeklyMaterialPurchase;
use App\Models\Worker;
use App\Models\WorkerAssignment;
use App\Models\WorkerSalaryPayment;
use App\Models\WorkerUnitPayroll;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function () {
    foreach (['founder', 'supervisor', 'admin', 'finance', 'marketing', 'pengawas_project'] as $r) {
        Role::findOrCreate($r, 'web');
    }

    $this->founder = User::create([
        'name' => 'Founder ProdCheck',
        'email' => 'founder_prodcheck@example.com',
        'password' => bcrypt('password'),
        'role' => 'founder',
        'is_active' => true,
    ]);
    $this->founder->assignRole('founder');

    $this->supervisor = User::create([
        'name' => 'Supervisor ProdCheck',
        'email' => 'supervisor_prodcheck@example.com',
        'password' => bcrypt('password'),
        'role' => 'supervisor',
        'is_active' => true,
    ]);
    $this->supervisor->assignRole('supervisor');

    $this->pengawas = User::create([
        'name' => 'Pengawas Project A',
        'email' => 'pengawas_proj_a@example.com',
        'password' => bcrypt('password'),
        'role' => 'pengawas_project',
        'is_active' => true,
    ]);
    $this->pengawas->assignRole('pengawas_project');

    $this->projectA = Project::create([
        'name' => 'Proyek A Ditugaskan',
        'location' => 'Pekanbaru',
        'standard_land_area' => 100,
        'excess_price_per_sqm' => 1000000,
        'base_price' => 150000000,
        'total_project_price' => 500000000,
        'status' => 'aktif',
        'created_by' => $this->founder->id,
    ]);

    $this->projectB = Project::create([
        'name' => 'Proyek B Rahasia',
        'location' => 'Kampar',
        'standard_land_area' => 100,
        'excess_price_per_sqm' => 1000000,
        'base_price' => 150000000,
        'total_project_price' => 500000000,
        'status' => 'aktif',
        'created_by' => $this->founder->id,
    ]);

    $this->unitA = Unit::create([
        'project_id' => $this->projectA->id,
        'code' => 'PA-01',
        'category' => 'kavling',
        'type' => 'kavling',
        'land_area' => 100,
        'status' => 'tersedia',
        'created_by' => $this->founder->id,
    ]);

    $this->unitB = Unit::create([
        'project_id' => $this->projectB->id,
        'code' => 'PB-01',
        'category' => 'kavling',
        'type' => 'kavling',
        'land_area' => 100,
        'status' => 'tersedia',
        'created_by' => $this->founder->id,
    ]);

    WorkerAssignment::create([
        'user_id' => $this->pengawas->id,
        'project_id' => $this->projectA->id,
        'assigned_role' => 'Pengawas Lapangan',
        'status' => 'active',
        'start_date' => now()->toDateString(),
    ]);
});

// =========================================================================
// C2: Supervisor vs Founder Privilege Escalation Protection
// =========================================================================

test('C2: supervisor cannot create, edit, deactivate, or delete a Founder account but can manage non-founder staff', function () {
    $otherFounder = User::create([
        'name' => 'Founder Kedua',
        'email' => 'founder_two@example.com',
        'password' => bcrypt('password'),
        'role' => 'founder',
        'is_active' => true,
    ]);
    $otherFounder->assignRole('founder');

    // 1. Supervisor cannot open edit modal for Founder
    Livewire::actingAs($this->supervisor)
        ->test(UsersIndex::class)
        ->call('openEditModal', $otherFounder->id)
        ->assertSet('showModal', false);

    // 2. Supervisor cannot directly tamper editingUserId to modify Founder
    Livewire::actingAs($this->supervisor)
        ->test(UsersIndex::class)
        ->set('editingUserId', $otherFounder->id)
        ->set('name', 'Hijacked Name')
        ->set('email', $otherFounder->email)
        ->set('role', 'marketing')
        ->call('saveUser');

    expect($otherFounder->fresh()->name)->toBe('Founder Kedua')
        ->and($otherFounder->fresh()->role)->toBe('founder');

    // 3. Supervisor cannot create a new user with role 'founder'
    Livewire::actingAs($this->supervisor)
        ->test(UsersIndex::class)
        ->set('name', 'Rogue Founder')
        ->set('email', 'rogue_founder@example.com')
        ->set('password', 'secret123')
        ->set('role', 'founder')
        ->call('saveUser')
        ->assertHasErrors(['role']);

    expect(User::where('email', 'rogue_founder@example.com')->exists())->toBeFalse();

    // 4. Supervisor cannot toggleStatus or deleteUser on a Founder
    Livewire::actingAs($this->supervisor)
        ->test(UsersIndex::class)
        ->call('toggleStatus', $otherFounder->id)
        ->call('deleteUser', $otherFounder->id);

    expect($otherFounder->fresh())->not->toBeNull()
        ->and((bool) $otherFounder->fresh()->is_active)->toBeTrue();

    // 5. Supervisor CAN still create & manage non-founder accounts (e.g. marketing)
    Livewire::actingAs($this->supervisor)
        ->test(UsersIndex::class)
        ->set('name', 'Marketing Baru Sup')
        ->set('email', 'mkt_by_sup@example.com')
        ->set('password', 'secret123')
        ->set('role', 'marketing')
        ->call('saveUser')
        ->assertHasNoErrors();

    $mkt = User::where('email', 'mkt_by_sup@example.com')->first();
    expect($mkt)->not->toBeNull()
        ->and($mkt->role)->toBe('marketing');
});

// =========================================================================
// C3: Cross-Project IDOR Protection for pengawas_project
// =========================================================================

test('C3: pengawas_project is blocked from unassigned project PDFs and allowed on assigned project PDFs', function () {
    $workerA = Worker::create(['name' => 'Tukang A', 'type' => 'tukang', 'status' => 'active', 'created_by' => $this->founder->id]);
    $workerB = Worker::create(['name' => 'Tukang B', 'type' => 'tukang', 'status' => 'active', 'created_by' => $this->founder->id]);

    $matA = WeeklyMaterialPurchase::create([
        'project_id' => $this->projectA->id,
        'unit_id' => $this->unitA->id,
        'worker_id' => $workerA->id,
        'item_name' => 'Semen Proyek A',
        'quantity' => 5,
        'unit_measure' => 'sak',
        'unit_price' => 70000,
        'total_price' => 350000,
        'purchase_date' => now()->toDateString(),
        'payment_status' => 'lunas',
        'pengawas_id' => $this->pengawas->id,
    ]);

    $matB = WeeklyMaterialPurchase::create([
        'project_id' => $this->projectB->id,
        'unit_id' => $this->unitB->id,
        'worker_id' => $workerB->id,
        'item_name' => 'Semen Rahasia B',
        'quantity' => 10,
        'unit_measure' => 'sak',
        'unit_price' => 70000,
        'total_price' => 700000,
        'purchase_date' => now()->toDateString(),
        'payment_status' => 'lunas',
        'pengawas_id' => $this->founder->id,
    ]);

    $payrollA = WorkerUnitPayroll::create([
        'worker_id' => $workerA->id,
        'unit_id' => $this->unitA->id,
        'project_id' => $this->projectA->id,
        'agreed_salary' => 5000000,
        'status' => 'berjalan',
        'created_by' => $this->founder->id,
    ]);
    $payA = WorkerSalaryPayment::create([
        'worker_unit_payroll_id' => $payrollA->id,
        'payment_date' => now()->toDateString(),
        'amount_gross' => 1000000,
        'amount_paid' => 1000000,
        'payment_method' => 'transfer_bank',
        'created_by' => $this->founder->id,
    ]);

    $payrollB = WorkerUnitPayroll::create([
        'worker_id' => $workerB->id,
        'unit_id' => $this->unitB->id,
        'project_id' => $this->projectB->id,
        'agreed_salary' => 8000000,
        'status' => 'berjalan',
        'created_by' => $this->founder->id,
    ]);
    $payB = WorkerSalaryPayment::create([
        'worker_unit_payroll_id' => $payrollB->id,
        'payment_date' => now()->toDateString(),
        'amount_gross' => 2000000,
        'amount_paid' => 2000000,
        'payment_method' => 'transfer_bank',
        'created_by' => $this->founder->id,
    ]);

    // Assigned Project A endpoints -> 200 OK
    $this->actingAs($this->pengawas)->get(route('units.expenses-pdf', $this->unitA->id))->assertOk();
    $this->actingAs($this->pengawas)->get(route('material-purchases.receipt', $matA->id))->assertOk();
    $this->actingAs($this->pengawas)->get(route('units.payroll.spk-pdf', $payrollA->id))->assertOk();
    $this->actingAs($this->pengawas)->get(route('payroll.receipt', $payA->uuid))->assertOk();
    $this->actingAs($this->pengawas)->get(route('field-expenses.export-pdf', ['project_id' => $this->projectA->id]))->assertOk();

    // Unassigned Project B endpoints -> 403 Forbidden
    $this->actingAs($this->pengawas)->get(route('units.expenses-pdf', $this->unitB->id))->assertForbidden();
    $this->actingAs($this->pengawas)->get(route('material-purchases.receipt', $matB->id))->assertForbidden();
    $this->actingAs($this->pengawas)->get(route('units.payroll.spk-pdf', $payrollB->id))->assertForbidden();
    $this->actingAs($this->pengawas)->get(route('payroll.receipt', $payB->uuid))->assertForbidden();
    $this->actingAs($this->pengawas)->get(route('field-expenses.export-pdf', ['project_id' => $this->projectB->id]))->assertForbidden();
    $this->actingAs($this->pengawas)->get(route('field-expenses.export-pdf', ['unit_id' => $this->unitB->id]))->assertForbidden();
});

test('C3: pengawas_project is scoped in FieldExpenses, Workers, and Units Show child actions', function () {
    $workerB = Worker::create(['name' => 'Mandor Khusus B', 'type' => 'mandor', 'status' => 'active', 'created_by' => $this->founder->id]);
    WorkerAssignment::create([
        'worker_id' => $workerB->id,
        'project_id' => $this->projectB->id,
        'unit_id' => $this->unitB->id,
        'assigned_role' => 'Mandor B',
        'status' => 'active',
        'start_date' => now()->toDateString(),
    ]);

    $matA = WeeklyMaterialPurchase::create([
        'project_id' => $this->projectA->id,
        'unit_id' => $this->unitA->id,
        'item_name' => 'Cat Proyek A',
        'quantity' => 2,
        'unit_measure' => 'kaleng',
        'unit_price' => 100000,
        'total_price' => 200000,
        'purchase_date' => now()->toDateString(),
        'payment_status' => 'lunas',
        'pengawas_id' => $this->pengawas->id,
    ]);

    $matB = WeeklyMaterialPurchase::create([
        'project_id' => $this->projectB->id,
        'unit_id' => $this->unitB->id,
        'item_name' => 'Besi Proyek B',
        'quantity' => 5,
        'unit_measure' => 'batang',
        'unit_price' => 100000,
        'total_price' => 500000,
        'purchase_date' => now()->toDateString(),
        'payment_status' => 'lunas',
        'pengawas_id' => $this->founder->id,
    ]);

    // 1. FieldExpenses only shows Project A and blocks editing/deleting Project B expense
    Livewire::actingAs($this->pengawas)
        ->test(FieldExpensesIndex::class)
        ->assertViewHas('totalMaterial', 200000.0)
        ->assertViewHas('projects', fn ($projs) => $projs->pluck('id')->all() === [$this->projectA->id])
        ->call('openEditModal', 'material', $matB->id)
        ->assertSet('showEditModal', false)
        ->call('deleteExpense', 'material', $matB->id);

    expect(WeeklyMaterialPurchase::find($matB->id))->not->toBeNull();
    expect(WeeklyMaterialPurchase::find($matA->id))->not->toBeNull();

    // 2. Workers\Index hides worker assigned exclusively to Project B & blocks assigning to Project B or toggling them
    Livewire::actingAs($this->pengawas)
        ->test(WorkersIndex::class)
        ->assertViewHas('workers', fn ($p) => !$p->getCollection()->contains('id', $workerB->id))
        ->call('toggleStatus', $workerB->id)
        ->set('assignWorkerId', $workerB->id)
        ->set('assignProjectId', $this->projectB->id)
        ->call('saveAssignment');

    expect($workerB->fresh()->status)->toBe('active');
    expect(WorkerAssignment::where('worker_id', $workerB->id)->where('project_id', $this->projectB->id)->count())->toBe(1);

    // 3. Units\Show on Unit A rejects deleting a material belonging to Unit B (ModelNotFound -> 404)
    $this->expectException(ModelNotFoundException::class);
    Livewire::actingAs($this->pengawas)
        ->test(UnitsShow::class, ['id' => $this->unitA->id])
        ->call('deleteMaterialPurchase', $matB->id);
});

// =========================================================================
// Item 7: Custom Indonesian Error Pages (403, 404, 419, 429, 500, 503)
// =========================================================================

test('Item 7: custom branded Indonesian error pages render cleanly for 403, 404, 419, 429, 500, and 503', function () {
    $pages = [
        '403' => 'Akses Ditolak',
        '404' => 'Halaman Tidak Ditemukan',
        '419' => 'Sesi Halaman Kedaluwarsa',
        '429' => 'Terlalu Banyak Permintaan',
        '500' => 'Gangguan Sistem Internal',
        '503' => 'Sistem Sedang Pemeliharaan',
    ];

    foreach ($pages as $code => $expectedTitle) {
        $data = $code === '403'
            ? ['exception' => new HttpException(403, 'Pesan khusus pengawas proyek.')]
            : [];

        $html = view("errors.{$code}", $data)->render();

        expect($html)
            ->toContain("HTTP {$code}")
            ->toContain($expectedTitle)
            ->toContain('PT. Atlantik Perkasa Abadi')
            ->toContain('noindex, nofollow');

        if ($code === '403') {
            expect($html)->toContain('Pesan khusus pengawas proyek.');
        }
    }

    // Live HTTP 404 & 403 integration checks
    $this->actingAs($this->founder)
        ->get('/halaman-tidak-pernah-ada-xyz')
        ->assertNotFound()
        ->assertSee('Halaman Tidak Ditemukan')
        ->assertSee('PT. Atlantik Perkasa Abadi');

    $this->actingAs($this->pengawas)
        ->get(route('installments.index'))
        ->assertForbidden()
        ->assertSee('Akses Ditolak')
        ->assertSee('PT. Atlantik Perkasa Abadi');
});

