<?php

namespace App\Livewire\Units;

use App\Models\Booking;
use App\Models\CashflowTransaction;
use App\Models\Project;
use App\Models\Unit;
use App\Models\WorkerAssignment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Livewire\Traits\WithFileUploadValidation;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;
    use WithFileUploads;
    use WithFileUploadValidation;

    public $project_id;
    public $showModal = false;

    // Unit Form State
    public $selected_project_id = '';
    public $code = '';
    public $type = 'kavling';
    public $category = 'kavling';
    public $infra_type = 'parit';
    public $building_area = 0;
    public $floors_count = 1;
    public $specifications = '';
    public $land_width = 10.00;
    public $land_length = 10.00;
    public $land_area = 100.00;
    public $hpp = null;
    public $editingUnitId = null;

    public $category_filter = '';
    public $status_filter = '';
    public string $search = '';
    public string $viewMode = 'table'; // 'table' or 'siteplan'

    // Booking Modal State
    public $showBookingModal = false;
    public $bookingUnitId = null;
    public $bookingUnitCode = '';
    public $buyer_name = '';
    public $buyer_phone = '';
    public $booking_amount = 5000000;
    public $dp_amount = 25000000;
    public ?string $booking_date = null;
    public ?string $expiry_date = null;
    public $booking_notes = '';
    public $receipt_photo = null;

    // Computed preview properties for auto calculation
    public $previewBasePrice = 0;
    public $previewExcessArea = 0;
    public $previewExcessCost = 0;
    public $previewRecommendedHpp = 0;

    protected $queryString = ['project_id', 'category_filter', 'status_filter', 'search'];

    public function mount()
    {
        if ($this->project_id) {
            $this->selected_project_id = $this->project_id;
        }
    }

    public function setViewMode(string $mode): void
    {
        if (in_array($mode, ['table', 'siteplan'])) {
            $this->viewMode = $mode;
            $this->resetPage();
        }
    }

    public function updated($propertyName)
    {
        if (in_array($propertyName, ['search', 'status_filter', 'category_filter', 'project_id'])) {
            $this->resetPage();
        }
        if (in_array($propertyName, ['selected_project_id', 'land_width', 'land_length', 'land_area'])) {
            $this->calculateLandPreview();
        }
        if ($propertyName === 'category' && $this->category !== 'infrastruktur') {
            $this->type = $this->category;
        }
    }

    public function updatedLandLength()
    {
        $this->calculateLandPreview();
    }

    public function updatedLandWidth()
    {
        $this->calculateLandPreview();
    }

    public function calculateLandPreview()
    {
        if ((float)$this->land_width > 0 && (float)$this->land_length > 0) {
            $this->land_area = round((float)$this->land_width * (float)$this->land_length, 2);
        }

        if ($this->selected_project_id && $this->category !== 'infrastruktur') {
            $project = Project::find($this->selected_project_id);
            if ($project) {
                $this->previewBasePrice = (float)$project->base_price;
                $this->previewExcessArea = max(0, (float)$this->land_area - (float)$project->standard_land_area);
                $this->previewExcessCost = $this->previewExcessArea * (float)$project->excess_price_per_sqm;
                $this->previewRecommendedHpp = $this->previewBasePrice + $this->previewExcessCost;
                
                if (is_null($this->hpp) || $this->hpp == 0 || $this->editingUnitId === null) {
                    $this->hpp = $this->previewRecommendedHpp;
                }
            }
        }
    }

    public function openModal()
    {
        $this->resetInputFields();
        if ($this->project_id) {
            $this->selected_project_id = $this->project_id;
        } elseif (Project::count() > 0) {
            $this->selected_project_id = Project::first()->id;
        }
        $this->calculateLandPreview();
        $this->showModal = true;
    }

    public function closeModal()
    {
        $this->showModal = false;
    }

    public function resetInputFields()
    {
        $this->selected_project_id = '';
        $this->code = '';
        $this->type = 'kavling';
        $this->category = 'kavling';
        $this->infra_type = 'parit';
        $this->building_area = 0;
        $this->floors_count = 1;
        $this->specifications = '';
        $this->land_width = 10.00;
        $this->land_length = 10.00;
        $this->land_area = 100.00;
        $this->hpp = null;
        $this->editingUnitId = null;
        $this->previewBasePrice = 0;
        $this->previewExcessArea = 0;
        $this->previewExcessCost = 0;
        $this->previewRecommendedHpp = 0;
    }

    public function saveUnit()
    {
        $user = auth()->user();
        if (!$user->isAdminOrFounder() && !$user->isSupervisor()) {
            session()->flash('error', 'Hanya Founder, Admin, dan Supervisor yang berhak mengedit stok dan unit.');
            return;
        }

        $this->validate([
            'selected_project_id' => 'required|exists:projects,id',
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('units', 'code')
                    ->where('project_id', $this->selected_project_id)
                    ->ignore($this->editingUnitId),
            ],
            'category' => 'required|in:kavling,rumah,infrastruktur',
            'infra_type' => 'nullable|string',
            'building_area' => 'nullable|numeric|min:0',
            'floors_count' => 'nullable|integer|min:1',
            'land_area' => 'required|numeric|min:0',
            'hpp' => 'nullable|numeric|min:0',
        ], [
            'selected_project_id.required' => 'Proyek wajib dipilih.',
            'code.required' => 'Kode unit wajib diisi.',
            'code.unique' => 'Kode unit "' . strtoupper($this->code) . '" sudah terdaftar pada proyek ini! Kode unit tidak boleh sama.',
        ]);

        $project = Project::findOrFail($this->selected_project_id);

        $excessLandArea = 0;
        $excessCost = 0;
        $finalHpp = 0;
        $unitType = $this->category;
        $unitStatus = 'tersedia';

        if ($this->category === 'infrastruktur') {
            $unitType = $this->infra_type ?: 'parit';
            $finalHpp = $this->hpp ?? 0;
            $unitStatus = $this->editingUnitId ? Unit::find($this->editingUnitId)->status : 'infrastruktur';
        } else {
            $excessLandArea = max(0, $this->land_area - $project->standard_land_area);
            $excessCost = $excessLandArea * $project->excess_price_per_sqm;
            $finalHpp = $this->hpp ?? ($project->base_price + $excessCost);
            $unitStatus = $this->editingUnitId ? Unit::find($this->editingUnitId)->status : 'tersedia';
        }

        $isEdit = !empty($this->editingUnitId);

        $unit = Unit::updateOrCreate(
            ['id' => $this->editingUnitId],
            [
                'project_id' => $project->id,
                'code' => strtoupper($this->code),
                'type' => $unitType,
                'category' => $this->category,
                'building_area' => $this->category === 'rumah' ? $this->building_area : null,
                'floors_count' => $this->category === 'rumah' ? $this->floors_count : 1,
                'specifications' => $this->specifications,
                'land_width' => $this->land_width,
                'land_length' => $this->land_length,
                'land_area' => $this->land_area,
                'excess_land_area' => $excessLandArea,
                'excess_cost' => $excessCost,
                'hpp' => $finalHpp,
                'status' => $unitStatus,
                'created_by' => auth()->id(),
            ]
        );

        if ($isEdit) {
            \App\Services\ActivityLogger::log('UNIT_UPDATED', "Data Unit {$unit->code} (Proyek: {$project->name}) diperbarui oleh " . auth()->user()->name);
        } else {
            \App\Services\ActivityLogger::log('UNIT_CREATED', "Unit baru {$unit->code} (Proyek: {$project->name}) berhasil ditambahkan ke sistem.");
        }

        $label = $this->category === 'infrastruktur' ? 'Infrastruktur Kawasan (' . strtoupper($unitType) . ')' : ucfirst($unit->category);
        session()->flash('success', 'Data unit ' . $unit->code . ' (' . $label . ') berhasil disimpan!');
        $this->closeModal();
    }

    public function editUnit($id)
    {
        $unit = Unit::findOrFail($id);
        $this->editingUnitId = $unit->id;
        $this->selected_project_id = $unit->project_id;
        $this->code = $unit->code;
        $this->category = $unit->category ?? ($unit->status === 'infrastruktur' ? 'infrastruktur' : 'kavling');
        $this->type = $unit->type;
        $this->infra_type = $unit->category === 'infrastruktur' ? $unit->type : 'parit';
        $this->building_area = $unit->building_area ?? 0;
        $this->floors_count = $unit->floors_count ?? 1;
        $this->specifications = is_array($unit->specifications) ? json_encode($unit->specifications) : ($unit->specifications ?? '');
        $this->land_width = $unit->land_width;
        $this->land_length = $unit->land_length;
        $this->land_area = $unit->land_area;
        $this->hpp = $unit->hpp;

        $this->calculateLandPreview();
        $this->showModal = true;
    }

    public function deleteUnit($id)
    {
        $user = auth()->user();
        if (!$user || !$user->isSuperAdmin()) {
            session()->flash('error', 'Hanya Founder dan Supervisor yang berhak menghapus unit dari sistem.');
            return;
        }

        $unit = Unit::findOrFail($id);
        $code = $unit->code;

        \App\Services\CascadeDeletionService::deleteUnit($unit);

        \App\Services\ActivityLogger::log('UNIT_DELETED', "Admin Utama ({$user->name}) menghapus Unit {$code} dari sistem.");
        session()->flash('success', 'Unit ' . $code . ' berhasil dihapus dari sistem!');
    }

    // Direct In-System Booking Methods
    public function openBookingModal($unitId)
    {
        $user = auth()->user();
        if (!$user || (!$user->isFinance() && !$user->isFounder())) {
            session()->flash('error', 'Hanya tim Finance dan Founder yang berhak mendaftarkan booking unit.');
            return;
        }

        $unit = Unit::findOrFail($unitId);
        if ($unit->category === 'infrastruktur' || $unit->status === 'infrastruktur') {
            session()->flash('error', 'Unit Fasilitas Umum / Infrastruktur tidak dapat dibooking untuk penjualan.');
            return;
        }

        $this->bookingUnitId = $unit->id;
        $this->bookingUnitCode = $unit->code;
        $this->buyer_name = '';
        $this->buyer_phone = '';
        $this->booking_amount = 5000000;
        $this->dp_amount = 0;
        $this->booking_date = now()->toDateString();
        $this->expiry_date = now()->addDays(14)->toDateString();
        $this->booking_notes = 'Booking unit ' . $unit->code . ' via sistem.';
        $this->receipt_photo = null;
        $this->showBookingModal = true;
    }

    public function updatedReceiptPhoto(): void
    {
        $this->validate([
            'receipt_photo' => 'nullable|file|mimes:jpg,jpeg,png,webp,heic,heif,pdf|max:10240',
        ]);
    }

    public function saveBooking()
    {
        $user = auth()->user();
        if (!$user || (!$user->isFinance() && !$user->isFounder())) {
            session()->flash('error', 'Hanya tim Finance dan Founder yang berhak mendaftarkan booking unit.');
            return;
        }

        $this->validate([
            'buyer_name' => 'required|string|max:255',
            'buyer_phone' => 'required|string|max:50',
            'booking_amount' => 'required|numeric|min:1000',
            'booking_date' => 'required|date',
            'expiry_date' => 'nullable|date|after_or_equal:booking_date',
            'receipt_photo' => 'nullable|image|max:2048',
        ]);

        $receiptPath = null;
        if ($this->receipt_photo) {
            $receiptPath = $this->receipt_photo->store('receipts/bookings', 'public');
        }

        $result = DB::transaction(function () use ($receiptPath) {
            $unit = Unit::lockForUpdate()->findOrFail($this->bookingUnitId);

            if (in_array($unit->status, ['terjual', 'converted', 'lunas', 'infrastruktur'], true) || $unit->category === 'infrastruktur') {
                return ['blocked' => true, 'unit' => $unit];
            }

            $booking = Booking::create([
                'project_id' => $unit->project_id,
                'unit_id' => $unit->id,
                'buyer_name' => $this->buyer_name,
                'buyer_phone' => $this->buyer_phone,
                'booking_type' => 'unit',
                'booking_amount' => $this->booking_amount,
                'dp_amount' => 0,
                'booking_date' => $this->booking_date,
                'expiry_date' => $this->expiry_date ?: \Carbon\Carbon::parse($this->booking_date)->addDays(14)->toDateString(),
                'status' => 'active',
                'notes' => $this->booking_notes,
                'receipt_photo_path' => $receiptPath,
                'created_by' => auth()->id(),
            ]);

            if ((float) $this->booking_amount > 0) {
                CashflowTransaction::create([
                    'project_id' => $unit->project_id,
                    'unit_id' => $unit->id,
                    'type' => 'masuk',
                    'category' => 'penjualan_unit',
                    'amount' => $this->booking_amount,
                    'transaction_date' => $this->booking_date,
                    'description' => "Kas Masuk Tanda Jadi / Booking Fee dari {$this->buyer_name} (Unit {$unit->code})",
                    'reference_type' => Booking::class,
                    'reference_id' => $booking->id,
                    'receipt_photo_path' => $receiptPath,
                    'created_by' => auth()->id(),
                ]);
            }

            $unit->update(['status' => 'booked']);

            return ['blocked' => false, 'unit' => $unit];
        });

        if ($result['blocked']) {
            session()->flash('error', 'Unit ini tidak dapat dibooking karena sudah berstatus terjual/lunas atau fasilitas umum.');
            $this->showBookingModal = false;
            return;
        }

        $unit = $result['unit'];

        \App\Services\ActivityLogger::log('BOOKING_CREATED', "Booking fee unit {$unit->code} atas nama {$this->buyer_name} tercatat di sistem.");

        session()->flash('success', 'Booking unit ' . $unit->code . ' atas nama ' . $this->buyer_name . ' berhasil dicatat di sistem!');
        $this->showBookingModal = false;
    }

    public function render()
    {
        $baseStatsQuery = Unit::query();

        if ($this->search) {
            $search = '%' . trim($this->search) . '%';
            $baseStatsQuery->where(function ($q) use ($search) {
                $q->where('code', 'like', $search)
                  ->orWhere('type', 'like', $search)
                  ->orWhere('category', 'like', $search)
                  ->orWhere('specifications', 'like', $search)
                  ->orWhereHas('project', function ($pQ) use ($search) {
                      $pQ->where('name', 'like', $search);
                  })
                  ->orWhereHas('activeAssignments.worker', function ($wQ) use ($search) {
                      $wQ->where('name', 'like', $search);
                  });
            });
        }

        $user = auth()->user();
        $assignedProjectIds = collect();
        if ($user && $user->isPengawasProject()) {
            $assignedProjectIds = WorkerAssignment::where('user_id', $user->id)
                ->where('status', 'active')
                ->pluck('project_id');
            $baseStatsQuery->whereIn('project_id', $assignedProjectIds);
        }

        if ($this->project_id) {
            $baseStatsQuery->where('project_id', $this->project_id);
        }

        if ($this->category_filter) {
            $baseStatsQuery->where('category', $this->category_filter);
        }

        // Computed dynamic statistics in 1 single aggregate query instead of 4 COUNT queries
        $unitStatsRow = (clone $baseStatsQuery)
            ->selectRaw("
                COUNT(*) as total_count,
                SUM(CASE WHEN status = 'tersedia' THEN 1 ELSE 0 END) as available_count,
                SUM(CASE WHEN status IN ('booked', 'menunggu_persetujuan') THEN 1 ELSE 0 END) as booked_count,
                SUM(CASE WHEN status IN ('disetujui', 'terjual', 'converted', 'lunas') THEN 1 ELSE 0 END) as sold_count
            ")
            ->first();
        $totalUnitsCount = (int) ($unitStatsRow->total_count ?? 0);
        $availableUnitsCount = (int) ($unitStatsRow->available_count ?? 0);
        $bookedUnitsCount = (int) ($unitStatsRow->booked_count ?? 0);
        $soldUnitsCount = (int) ($unitStatsRow->sold_count ?? 0);

        $isMarketing = $user && $user->isMarketing();
        $canSeeSales = $user ? $user->canViewSalesPrices() : false;
        $canViewGlobalExpenses = $user ? $user->canViewUnitExpenses() : false;
        $needsExpenses = $canViewGlobalExpenses || $isMarketing;

        // Main Query with Status Filter & Role-Scoped Relations
        $eagerLoads = [
            'project',
            'creator',
            'activeAssignments.worker',
        ];
        if ($canSeeSales) {
            array_push(
                $eagerLoads,
                'installment.payments',
                'officialDocument.proposal',
                'proposals',
                'activeBooking',
                'bookings'
            );
        }
        if ($needsExpenses) {
            $eagerLoads[] = 'payrolls.payments';
        }

        $query = (clone $baseStatsQuery)->with($eagerLoads);
        if ($needsExpenses) {
            $query->withSum('materialPurchases', 'total_price')
                ->withCount(['materialPurchases', 'payrolls']);
        }

        if ($this->status_filter) {
            if ($this->status_filter === 'terjual') {
                $query->whereIn('status', ['terjual', 'disetujui', 'converted', 'lunas']);
            } elseif ($this->status_filter === 'booked') {
                $query->whereIn('status', ['booked', 'menunggu_persetujuan']);
            } elseif ($this->status_filter === 'infrastruktur') {
                $query->where(function ($q) {
                    $q->where('category', 'infrastruktur')
                      ->orWhere('status', 'infrastruktur');
                });
            } else {
                $query->where('status', $this->status_filter);
            }
        }

        if ($this->viewMode === 'siteplan') {
            $units = $query->orderBy('code', 'asc')->paginate(24);
        } else {
            $units = $query->latest()->paginate(12);
        }

        if ($user && $user->isPengawasProject()) {
            $projects = Project::where('status', 'aktif')->whereIn('id', $assignedProjectIds)->get(['id', 'name', 'status', 'standard_land_area', 'base_price', 'excess_price_per_sqm']);
        } else {
            $projects = Project::where('status', 'aktif')->get(['id', 'name', 'status', 'standard_land_area', 'base_price', 'excess_price_per_sqm']);
        }

        $dealtUnitIds = $isMarketing ? $user->dealtUnitIds() : [];

        $unitPaymentsData = [];
        $unitExpensesData = [];
        foreach ($units as $unit) {
            $canSeeUnitInstallments = $canSeeSales && (!$isMarketing || in_array($unit->id, $dealtUnitIds, true));
            $canSeeUnitExpenses = $canViewGlobalExpenses || ($isMarketing && in_array($unit->id, $dealtUnitIds, true));

            if ($canSeeUnitInstallments) {
                $dealPrice = 0;
                $paidAmount = 0;
                $isSold = in_array($unit->status, ['disetujui', 'booked', 'terjual', 'converted', 'lunas']);

                if ($unit->installment) {
                    $dealPrice = (float)$unit->installment->total_price;
                    $paidAmount = (float)$unit->installment->down_payment + (float)$unit->installment->payments->sum('amount_paid');
                } elseif ($unit->final_selling_price > 0) {
                    $dealPrice = (float)$unit->final_selling_price;
                } elseif ($unit->officialDocument) {
                    $dealPrice = (float)($unit->officialDocument->proposal->proposed_price ?? 0);
                } elseif ($prop = $unit->proposals->where('status', 'disetujui')->first()) {
                    $dealPrice = (float)$prop->proposed_price;
                }

                $booking = $unit->activeBooking ?? $unit->bookings->whereIn('status', ['active', 'converted'])->sortByDesc('id')->first();
                if ($booking) {
                    if (!$unit->installment) {
                        if ($dealPrice <= 0) {
                            $dealPrice = (float)($booking->total_price ?? $booking->booking_amount);
                        }
                        $paidAmount = max((float) $booking->dp_amount, (float) $booking->booking_amount);
                    }
                }

                if (!$isSold) {
                    $paidAmount = 0;
                }

                $remainingAmount = max(0, $dealPrice - $paidAmount);

                $unitPaymentsData[$unit->id] = [
                    'deal_price' => $dealPrice,
                    'paid_amount' => $paidAmount,
                    'remaining_amount' => $remainingAmount,
                    'is_sold' => $isSold,
                ];
            } else {
                $unitPaymentsData[$unit->id] = [
                    'deal_price' => 0,
                    'paid_amount' => 0,
                    'remaining_amount' => 0,
                    'is_sold' => false,
                ];
            }

            if ($canSeeUnitExpenses) {
                // Realisasi Biaya Unit (Belanja Material via SQL aggregate + Gaji Terbayar)
                $matCost = (float) ($unit->material_purchases_sum_total_price ?? 0);
                $salaryCost = (float) $unit->payrolls->sum(fn($p) => (float)$p->payments->sum('amount_paid'));
                $contractCost = (float) $unit->payrolls->sum('agreed_salary');
                $realizedCost = $matCost + $salaryCost;
                $hasExpenses = ($matCost > 0 || $salaryCost > 0 || $contractCost > 0 || ((int) ($unit->material_purchases_count ?? 0) > 0) || $unit->payrolls->isNotEmpty());

                $unitExpensesData[$unit->id] = [
                    'has_expenses' => $hasExpenses,
                    'material_cost' => $matCost,
                    'salary_cost' => $salaryCost,
                    'contract_cost' => $contractCost,
                    'total_realized' => $realizedCost,
                ];
            } else {
                $unitExpensesData[$unit->id] = [
                    'has_expenses' => false,
                    'material_cost' => 0,
                    'salary_cost' => 0,
                    'contract_cost' => 0,
                    'total_realized' => 0,
                ];
            }
        }

        return view('livewire.units.index', [
            'units' => $units,
            'projects' => $projects,
            'dealtUnitIds' => $dealtUnitIds,
            'unitPaymentsData' => $unitPaymentsData,
            'unitExpensesData' => $unitExpensesData,
            'totalUnitsCount' => $totalUnitsCount,
            'availableUnitsCount' => $availableUnitsCount,
            'bookedUnitsCount' => $bookedUnitsCount,
            'soldUnitsCount' => $soldUnitsCount,
            'showModal' => $this->showModal,
            'showBookingModal' => $this->showBookingModal,
        ])->layout('components.layouts.app', ['title' => 'Manajemen Unit Kavling, Rumah & Infrastruktur']);
    }
}
