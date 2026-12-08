<?php

namespace App\Livewire\FieldExpenses;

use App\Models\Project;
use App\Models\Unit;
use App\Models\WeeklyMaterialPurchase;
use App\Models\WorkerSalaryPayment;
use App\Support\VerificationToken;
use App\Traits\WithDatePeriodFilter;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;
    use WithDatePeriodFilter;

    public $project_id = '';
    public $unit_id = '';
    public string $category_filter = 'all'; // 'all', 'salary', 'material'
    public string $search = '';

    protected $queryString = [
        'project_id' => ['except' => ''],
        'unit_id' => ['except' => ''],
        'category_filter' => ['except' => 'all'],
        'search' => ['except' => ''],
        'datePeriod' => ['except' => 'all'],
        'startDate' => ['except' => ''],
        'endDate' => ['except' => ''],
    ];

    // Viewer Modal State
    public bool $showViewerModal = false;
    public string $viewerTitle = '';
    public string $viewerType = ''; // 'image' or 'pdf'
    public string $viewerUrl = '';

    public function openViewer(string $title, string $type, string $url): void
    {
        $this->viewerTitle = $title;
        $this->viewerType = $type;
        $this->viewerUrl = $url;
        $this->showViewerModal = true;
    }

    public function closeViewer(): void
    {
        $this->showViewerModal = false;
        $this->viewerTitle = '';
        $this->viewerType = '';
        $this->viewerUrl = '';
    }

    public function mount(): void
    {
        $user = auth()->user();
        if (!$user || $user->isAdmin() || $user->isMarketing()) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin mengakses menu belanja & upah proyek.');
        }
    }

    public function updatedProjectId(): void
    {
        $this->unit_id = '';
        $this->resetPage();
    }

    public function updatedUnitId(): void
    {
        $this->resetPage();
    }

    public function updatedCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $user = auth()->user();
        $isPengawas = $user && $user->isPengawasProject();
        $assignedProjectIds = $isPengawas ? $user->assignedProjectIds() : [];

        if ($isPengawas && $this->project_id && !$user->canAccessProject((int) $this->project_id)) {
            $this->project_id = '';
            $this->unit_id = '';
        }

        // 1. Fetch Salary Payments
        $salaryQuery = WorkerSalaryPayment::with(['payroll.worker', 'payroll.unit', 'payroll.project']);
        if ($isPengawas) {
            $salaryQuery->whereHas('payroll', function ($q) use ($assignedProjectIds) {
                $q->whereIn('project_id', $assignedProjectIds);
            });
        }
        if ($this->project_id) {
            $salaryQuery->whereHas('payroll', function ($q) {
                $q->where('project_id', $this->project_id);
            });
        }
        if ($this->unit_id) {
            $salaryQuery->whereHas('payroll', function ($q) {
                $q->where('unit_id', $this->unit_id);
            });
        }
        if ($this->datePeriod !== 'all') {
            $this->applyDatePeriodFilter($salaryQuery, 'payment_date');
        }
        if ($this->search) {
            $term = '%' . trim($this->search) . '%';
            $salaryQuery->where(function ($q) use ($term) {
                $q->whereHas('payroll.worker', function ($workerQ) use ($term) {
                    $workerQ->where('name', 'like', $term);
                })
                ->orWhereHas('payroll.unit', function ($unitQ) use ($term) {
                    $unitQ->where('code', 'like', $term);
                })
                ->orWhereHas('payroll.project', function ($projQ) use ($term) {
                    $projQ->where('name', 'like', $term);
                });
            });
        }

        // 2. Fetch Material Purchases
        $materialQuery = WeeklyMaterialPurchase::with(['unit', 'project', 'worker', 'pengawas']);
        if ($isPengawas) {
            $materialQuery->whereIn('project_id', $assignedProjectIds);
        }
        if ($this->project_id) {
            $materialQuery->where('project_id', $this->project_id);
        }
        if ($this->unit_id) {
            $materialQuery->where('unit_id', $this->unit_id);
        }
        if ($this->datePeriod !== 'all') {
            $this->applyDatePeriodFilter($materialQuery, 'purchase_date');
        }
        if ($this->search) {
            $term = '%' . trim($this->search) . '%';
            $materialQuery->where(function ($q) use ($term) {
                $q->where('item_name', 'like', $term)
                  ->orWhere('notes', 'like', $term)
                  ->orWhereHas('unit', function ($unitQ) use ($term) {
                      $unitQ->where('code', 'like', $term);
                  })
                  ->orWhereHas('project', function ($projQ) use ($term) {
                      $projQ->where('name', 'like', $term);
                  })
                  ->orWhereHas('worker', function ($workerQ) use ($term) {
                      $workerQ->where('name', 'like', $term);
                  });
            });
        }

        // Calculate Totals (1 aggregate query per table, no eager loads)
        $totalSalary = (float) (clone $salaryQuery)->setEagerLoads([])->sum('amount_paid');
        $totalMaterial = (float) (clone $materialQuery)->setEagerLoads([])->sum('total_price');
        $totalExpenses = $totalSalary + $totalMaterial;

        // Build SQL UNION ALL pagination (only hydrate <= 15 rows on current page)
        $perPage = 15;
        $currentPage = LengthAwarePaginator::resolveCurrentPage('page');

        $includeSalary = $this->category_filter === 'all' || $this->category_filter === 'salary';
        $includeMaterial = $this->category_filter === 'all' || $this->category_filter === 'material';

        $salaryIdQuery = $includeSalary
            ? (clone $salaryQuery)->setEagerLoads([])->toBase()->selectRaw(
                "worker_salary_payments.id as record_id, 'salary' as record_type, COALESCE(worker_salary_payments.payment_date, DATE(worker_salary_payments.created_at)) as sort_date"
            )
            : null;

        $materialIdQuery = $includeMaterial
            ? (clone $materialQuery)->setEagerLoads([])->toBase()->selectRaw(
                "weekly_material_purchases.id as record_id, 'material' as record_type, COALESCE(weekly_material_purchases.purchase_date, DATE(weekly_material_purchases.created_at)) as sort_date"
            )
            : null;

        if ($salaryIdQuery && $materialIdQuery) {
            $unionQuery = $salaryIdQuery->unionAll($materialIdQuery);
        } else {
            $unionQuery = $salaryIdQuery ?? $materialIdQuery;
        }

        $totalRows = ($includeSalary ? (int) (clone $salaryQuery)->setEagerLoads([])->count() : 0)
            + ($includeMaterial ? (int) (clone $materialQuery)->setEagerLoads([])->count() : 0);

        $pageRefs = $unionQuery && $totalRows > 0
            ? DB::query()
                ->fromSub(clone $unionQuery, 'combined_expenses')
                ->orderByDesc('sort_date')
                ->orderByDesc('record_id')
                ->forPage($currentPage, $perPage)
                ->get()
            : collect();

        $salaryIds = $pageRefs->where('record_type', 'salary')->pluck('record_id')->all();
        $materialIds = $pageRefs->where('record_type', 'material')->pluck('record_id')->all();

        $salaryModels = !empty($salaryIds)
            ? WorkerSalaryPayment::with(['payroll.worker', 'payroll.unit', 'payroll.project'])
                ->whereIn('id', $salaryIds)
                ->get()
                ->keyBy('id')
            : collect();

        $materialModels = !empty($materialIds)
            ? WeeklyMaterialPurchase::with(['unit', 'project', 'worker', 'pengawas'])
                ->whereIn('id', $materialIds)
                ->get()
                ->keyBy('id')
            : collect();

        $pageItems = $pageRefs->map(function ($ref) use ($salaryModels, $materialModels) {
            if ($ref->record_type === 'salary') {
                $sp = $salaryModels->get($ref->record_id);
                if (!$sp) {
                    return null;
                }

                return [
                    'id' => $sp->id,
                    'type' => 'salary',
                    'date' => $sp->payment_date ? $sp->payment_date->format('Y-m-d') : $sp->created_at->format('Y-m-d'),
                    'project_name' => $sp->payroll->project->name ?? '-',
                    'unit_code' => $sp->payroll->unit->code ?? 'General Proyek',
                    'title' => 'Pembayaran Gaji Pekerja: ' . ($sp->payroll->worker->name ?? 'Worker'),
                    'quantity_label' => '1 Kali Bayar',
                    'unit_price' => (float) $sp->amount_paid,
                    'total_price' => (float) $sp->amount_paid,
                    'receipt_photo' => $sp->receipt_photo_path ? asset('storage/' . $sp->receipt_photo_path) : null,
                    'pdf_url' => route('payroll.receipt', ['uuid' => $sp->uuid]),
                    'qr_url' => route('verify.payroll', ['uuid' => $sp->uuid]),
                    'timestamp' => $sp->payment_date ? $sp->payment_date->timestamp : $sp->created_at->timestamp,
                ];
            }

            $mp = $materialModels->get($ref->record_id);
            if (!$mp) {
                return null;
            }

            $qtyStr = number_format((float) $mp->quantity, ($mp->quantity == floor($mp->quantity) ? 0 : 2), ',', '.') . ' ' . $mp->unit_measure;
            $priceStr = 'Rp ' . number_format((float) $mp->unit_price, 0, ',', '.');

            return [
                'id' => $mp->id,
                'type' => 'material',
                'date' => $mp->purchase_date ? $mp->purchase_date->format('Y-m-d') : $mp->created_at->format('Y-m-d'),
                'project_name' => $mp->project->name ?? '-',
                'unit_code' => $mp->unit->code ?? 'General Proyek',
                'title' => $mp->item_name,
                'quantity_label' => $qtyStr . ' @ ' . $priceStr,
                'unit_price' => (float) $mp->unit_price,
                'total_price' => (float) $mp->total_price,
                'receipt_photo' => $mp->receipt_photo_path ? asset('storage/' . $mp->receipt_photo_path) : null,
                'pdf_url' => route('material-purchases.receipt', ['id' => $mp->id]),
                'qr_url' => route('verify.material-purchase', [
                    'id' => $mp->id,
                    't' => VerificationToken::make('material-purchase', $mp->id),
                ]),
                'timestamp' => $mp->purchase_date ? $mp->purchase_date->timestamp : $mp->created_at->timestamp,
            ];
        })->filter()->values();

        $paginatedExpenses = new LengthAwarePaginator(
            $pageItems,
            $totalRows,
            $perPage,
            $currentPage,
            [
                'path' => LengthAwarePaginator::resolveCurrentPath(),
                'pageName' => 'page',
            ]
        );

        $projects = $isPengawas
            ? Project::whereIn('id', $assignedProjectIds)->orderBy('name')->get(['id', 'name'])
            : Project::orderBy('name')->get(['id', 'name']);
        $availableUnits = ($this->project_id && (!$isPengawas || $user->canAccessProject((int) $this->project_id)))
            ? Unit::where('project_id', $this->project_id)->orderBy('code')->get(['id', 'project_id', 'code'])
            : collect();

        return view('livewire.field-expenses.index', [
            'expenses' => $paginatedExpenses,
            'totalExpenses' => $totalExpenses,
            'totalSalary' => $totalSalary,
            'totalMaterial' => $totalMaterial,
            'projects' => $projects,
            'availableUnits' => $availableUnits,
            'showViewerModal' => $this->showViewerModal,
            'showEditModal' => $this->showEditModal,
        ])->layout('components.layouts.app', ['title' => 'Laporan Belanja & Gaji Worker']);
    }

    // Modal Edit Transaksi Operasional State
    public bool $showEditModal = false;
    public string $editingType = ''; // 'material' or 'salary'
    public ?int $editingId = null;

    // Fields for Material Edit
    public string $edit_item_name = '';
    public $edit_quantity = 1;
    public string $edit_unit_measure = 'pcs';
    public $edit_unit_price = 0;
    public string $edit_purchase_date = '';
    public string $edit_notes = '';

    // Fields for Salary Edit
    public string $edit_payment_date = '';
    public $edit_amount_gross = 0;
    public string $edit_payment_method = 'transfer_bank';

    public function openEditModal(string $type, int $id): void
    {
        $user = auth()->user();
        if (!$user || (!$user->isSuperAdmin() && !$user->isFinance() && !$user->isPengawasProject())) {
            $err = 'Akses ditolak. Anda tidak memiliki hak akses mengedit pengeluaran proyek.';
            session()->flash('error', $err);
            $this->dispatch('notify', ['type' => 'error', 'title' => 'Gagal!', 'message' => $err]);
            return;
        }

        $this->resetValidation();
        $this->editingType = $type;
        $this->editingId = $id;

        if ($type === 'material') {
            $mat = WeeklyMaterialPurchase::findOrFail($id);
            if ($user->isPengawasProject() && !$user->canAccessProject($mat->project_id)) {
                $err = 'Akses ditolak. Pengeluaran material ini bukan bagian dari proyek pengawasan Anda.';
                session()->flash('error', $err);
                $this->dispatch('notify', ['type' => 'error', 'title' => 'Akses Ditolak', 'message' => $err]);
                return;
            }
            $this->edit_item_name = $mat->item_name;
            $this->edit_quantity = $mat->quantity;
            $this->edit_unit_measure = $mat->unit_measure;
            $this->edit_unit_price = $mat->unit_price;
            $this->edit_purchase_date = $mat->purchase_date ? $mat->purchase_date->format('Y-m-d') : date('Y-m-d');
            $this->edit_notes = $mat->notes ?? '';
        } elseif ($type === 'salary') {
            $sp = WorkerSalaryPayment::with('payroll')->findOrFail($id);
            if ($user->isPengawasProject() && !$user->canAccessProject($sp->payroll?->project_id)) {
                $err = 'Akses ditolak. Pembayaran gaji ini bukan bagian dari proyek pengawasan Anda.';
                session()->flash('error', $err);
                $this->dispatch('notify', ['type' => 'error', 'title' => 'Akses Ditolak', 'message' => $err]);
                return;
            }
            $this->edit_payment_date = $sp->payment_date ? $sp->payment_date->format('Y-m-d') : date('Y-m-d');
            $this->edit_amount_gross = $sp->amount_gross;
            $this->edit_payment_method = $sp->payment_method ?? 'transfer_bank';
            $this->edit_notes = $sp->notes ?? '';
        }

        $this->showEditModal = true;
    }

    public function editExpense(string $type, int $id): void
    {
        $this->openEditModal($type, $id);
    }

    public function closeEditModal(): void
    {
        $this->showEditModal = false;
        $this->editingType = '';
        $this->editingId = null;
    }

    public function saveEdit(): void
    {
        $user = auth()->user();
        if (!$user || (!$user->isSuperAdmin() && !$user->isFinance() && !$user->isPengawasProject())) {
            $err = 'Akses ditolak. Anda tidak memiliki hak akses mengubah pengeluaran proyek.';
            session()->flash('error', $err);
            $this->dispatch('notify', ['type' => 'error', 'title' => 'Gagal!', 'message' => $err]);
            return;
        }

        if (!$this->editingId) return;

        if ($this->editingType === 'material') {
            $this->validate([
                'edit_purchase_date' => 'required|date',
                'edit_item_name' => 'required|string|max:255',
                'edit_quantity' => 'required|numeric|min:0.01',
                'edit_unit_measure' => 'required|string|max:50',
                'edit_unit_price' => 'required|numeric|min:0',
                'edit_notes' => 'nullable|string',
            ]);

            $mat = WeeklyMaterialPurchase::with('unit')->findOrFail($this->editingId);
            if ($user->isPengawasProject() && !$user->canAccessProject($mat->project_id)) {
                $err = 'Akses ditolak. Pengeluaran material ini bukan bagian dari proyek pengawasan Anda.';
                session()->flash('error', $err);
                $this->dispatch('notify', ['type' => 'error', 'title' => 'Akses Ditolak', 'message' => $err]);
                $this->closeEditModal();
                return;
            }
            $totalPrice = (float)$this->edit_quantity * (float)$this->edit_unit_price;

            \Illuminate\Support\Facades\DB::transaction(function () use ($mat, $totalPrice) {
                $mat->update([
                    'item_name' => $this->edit_item_name,
                    'quantity' => $this->edit_quantity,
                    'unit_measure' => $this->edit_unit_measure,
                    'unit_price' => $this->edit_unit_price,
                    'total_price' => $totalPrice,
                    'purchase_date' => $this->edit_purchase_date,
                    'notes' => $this->edit_notes,
                ]);

                \App\Models\CashflowTransaction::where('reference_type', WeeklyMaterialPurchase::class)
                    ->where('reference_id', $mat->id)
                    ->update([
                        'amount' => $totalPrice,
                        'transaction_date' => $this->edit_purchase_date,
                        'description' => "Pembelian Material Unit " . ($mat->unit->code ?? 'General') . ": {$this->edit_item_name} ({$this->edit_quantity} {$this->edit_unit_measure})",
                    ]);
            });

            $msg = 'Data belanja material berhasil diperbarui!';
            \App\Services\ActivityLogger::log('FIELD_EXPENSE_UPDATED', "Data belanja material {$mat->item_name} diperbarui oleh " . auth()->user()->name);
            session()->flash('success', $msg);
            $this->dispatch('notify', ['type' => 'success', 'title' => 'Berhasil!', 'message' => $msg]);
        } elseif ($this->editingType === 'salary') {
            $this->validate([
                'edit_payment_date' => 'required|date',
                'edit_amount_gross' => 'required|numeric|min:1000',
                'edit_payment_method' => 'required|string',
                'edit_notes' => 'nullable|string',
            ]);

            $sp = WorkerSalaryPayment::with(['payroll.worker', 'payroll.unit'])->findOrFail($this->editingId);
            if ($user->isPengawasProject() && !$user->canAccessProject($sp->payroll?->project_id)) {
                $err = 'Akses ditolak. Pembayaran gaji ini bukan bagian dari proyek pengawasan Anda.';
                session()->flash('error', $err);
                $this->dispatch('notify', ['type' => 'error', 'title' => 'Akses Ditolak', 'message' => $err]);
                $this->closeEditModal();
                return;
            }
            $amountGross = (float)$this->edit_amount_gross;
            $loanDeduction = (float) ($sp->loan_deduction ?? 0);

            if ($amountGross < $loanDeduction) {
                $this->addError('edit_amount_gross', 'Nominal gaji kotor tidak boleh lebih kecil dari potongan kasbon (Rp ' . number_format($loanDeduction, 0, ',', '.') . ').');
                return;
            }

            $amountPaid = max(0.0, $amountGross - $loanDeduction);

            \Illuminate\Support\Facades\DB::transaction(function () use ($sp, $amountGross, $amountPaid) {
                $oldGross = (float)$sp->amount_gross;
                $sp->update([
                    'payment_date' => $this->edit_payment_date,
                    'amount_gross' => $amountGross,
                    'amount_paid' => $amountPaid,
                    'payment_method' => $this->edit_payment_method,
                    'notes' => $this->edit_notes,
                ]);

                if ($sp->payroll) {
                    $newPaidTotal = max(0.0, (float)$sp->payroll->paid_amount - $oldGross + $amountGross);
                    $status = $newPaidTotal >= (float)$sp->payroll->agreed_salary ? 'lunas' : 'berjalan';
                    $sp->payroll->update([
                        'paid_amount' => $newPaidTotal,
                        'status' => $status,
                    ]);
                }

                \App\Models\CashflowTransaction::where('reference_type', WorkerSalaryPayment::class)
                    ->where('reference_id', $sp->id)
                    ->update([
                        'amount' => $amountPaid,
                        'transaction_date' => $this->edit_payment_date,
                        'description' => "Gaji Worker: " . ($sp->payroll->worker->name ?? 'Worker') . " (Unit " . ($sp->payroll->unit->code ?? 'General') . ") - Rp " . number_format($amountPaid, 0, ',', '.'),
                    ]);
            });

            $msg = 'Data pembayaran gaji worker berhasil diperbarui!';
            \App\Services\ActivityLogger::log('FIELD_EXPENSE_UPDATED', "Data setoran gaji worker (" . ($sp->payroll->worker->name ?? 'Worker') . ") diperbarui oleh " . auth()->user()->name);
            session()->flash('success', $msg);
            $this->dispatch('notify', ['type' => 'success', 'title' => 'Berhasil!', 'message' => $msg]);
        }

        $this->closeEditModal();
    }

    public function deleteExpense(string $type, int $id): void
    {
        $user = auth()->user();
        if (!$user || (!$user->isSuperAdmin() && !$user->isPengawasProject())) {
            $err = 'Akses ditolak. Tim Finance tidak memiliki hak akses menghapus pengeluaran proyek.';
            session()->flash('error', $err);
            $this->dispatch('notify', ['type' => 'error', 'title' => 'Gagal!', 'message' => $err]);
            return;
        }

        if ($type === 'material') {
            $mat = WeeklyMaterialPurchase::find($id);
            if ($mat) {
                if ($user->isPengawasProject() && !$user->canAccessProject($mat->project_id)) {
                    $err = 'Akses ditolak. Anda tidak berhak menghapus belanja material di luar proyek pengawasan Anda.';
                    session()->flash('error', $err);
                    $this->dispatch('notify', ['type' => 'error', 'title' => 'Akses Ditolak', 'message' => $err]);
                    return;
                }
                $itemName = $mat->item_name;
                \Illuminate\Support\Facades\DB::transaction(function () use ($mat) {
                    \App\Models\CashflowTransaction::where('reference_type', WeeklyMaterialPurchase::class)
                        ->where('reference_id', $mat->id)
                        ->delete();
                    $mat->delete();
                });
                \App\Services\ActivityLogger::log('FIELD_EXPENSE_DELETED', "Catatan belanja material {$itemName} dihapus oleh " . auth()->user()->name);
                $msg = 'Data belanja material berhasil dihapus!';
                session()->flash('success', $msg);
                $this->dispatch('notify', ['type' => 'success', 'title' => 'Berhasil!', 'message' => $msg]);
            }
        } elseif ($type === 'salary') {
            $sp = WorkerSalaryPayment::with('payroll.worker')->find($id);
            if ($sp) {
                if ($user->isPengawasProject() && !$user->canAccessProject($sp->payroll?->project_id)) {
                    $err = 'Akses ditolak. Anda tidak berhak menghapus pembayaran gaji di luar proyek pengawasan Anda.';
                    session()->flash('error', $err);
                    $this->dispatch('notify', ['type' => 'error', 'title' => 'Akses Ditolak', 'message' => $err]);
                    return;
                }
                $workerName = $sp->payroll->worker->name ?? 'Worker';
                $payroll = $sp->payroll;
                \Illuminate\Support\Facades\DB::transaction(function () use ($sp, $payroll) {
                    \App\Models\CashflowTransaction::where('reference_type', WorkerSalaryPayment::class)
                        ->where('reference_id', $sp->id)
                        ->delete();

                    $oldGross = (float)$sp->amount_gross;
                    $sp->delete();

                    if ($payroll) {
                        $newPaidTotal = max(0, (float)$payroll->paid_amount - $oldGross);
                        $status = $newPaidTotal >= (float)$payroll->agreed_salary ? 'lunas' : 'berjalan';
                        $payroll->update([
                            'paid_amount' => $newPaidTotal,
                            'status' => $status,
                        ]);
                    }
                });
                \App\Services\ActivityLogger::log('FIELD_EXPENSE_DELETED', "Catatan setoran gaji worker {$workerName} dihapus oleh " . auth()->user()->name);
                $msg = 'Data pembayaran gaji worker berhasil dihapus!';
                session()->flash('success', $msg);
                $this->dispatch('notify', ['type' => 'success', 'title' => 'Berhasil!', 'message' => $msg]);
            }
        }
    }
}
