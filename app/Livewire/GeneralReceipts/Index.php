<?php

namespace App\Livewire\GeneralReceipts;

use App\Livewire\Traits\WithMediaViewer;
use App\Models\CashflowTransaction;
use App\Models\EmployeeSalary;
use App\Models\GeneralReceipt;
use App\Models\Project;
use App\Models\Unit;
use App\Models\User;
use App\Models\Worker;
use App\Services\ActivityLogger;
use App\Services\LetterNumberService;
use App\Traits\WithDatePeriodFilter;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;
    use WithDatePeriodFilter;
    use WithMediaViewer;

    public string $search = '';
    public string $categoryFilter = '';
    public string $typeFilter = '';
    public string $projectFilter = '';

    protected $queryString = [
        'search' => ['except' => ''],
        'categoryFilter' => ['except' => ''],
        'typeFilter' => ['except' => ''],
        'projectFilter' => ['except' => ''],
        'datePeriod' => ['except' => 'all'],
        'startDate' => ['except' => ''],
        'endDate' => ['except' => ''],
    ];

    // Modal Form State
    public bool $showModal = false;
    public ?int $editingId = null;

    public string $receipt_number = '';
    public string $category = '';
    public string $type = 'keluar';
    public string $party_role = 'pihak_kesatu';
    public string $receipt_date = '';
    public string $receipt_city = 'Pekanbaru';

    public string $party_name = '';
    public string $party_phone = '';
    public string $party_address = '';

    public string $project_id = '';
    public string $unit_id = '';
    public string $quick_payee_ref = '';

    public string $payment_for = '';
    public string $amount = '';
    public string $payment_method = 'Transfer Bank';
    public string $bank_name = '';
    public string $reference_no = '';
    public string $notes = '';
    public bool $record_cashflow = false;
    public bool $show_signature = false;

    public string $signer_name = '';
    public string $signer_position = '';

    // Metadata pratinjau langsung
    public string $selected_project_name = '';
    public string $selected_unit_code = '';

    private function ensureAuthorized(): User
    {
        $user = auth()->user();
        if (!$user || (!$user->isAdminOrFounder() && !$user->isFinance())) {
            abort(403, 'Akses ditolak. Menu Kwitansi Pembayaran Umum hanya dapat diakses oleh Founder, Supervisor, Admin, dan Finance.');
        }

        return $user;
    }

    public function canSyncCashflow(): bool
    {
        $user = auth()->user();

        return (bool) ($user && ($user->isSuperAdmin() || $user->isFinance()));
    }

    public function mount(): void
    {
        $this->ensureAuthorized();
        $this->receipt_date = date('Y-m-d');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatingTypeFilter(): void
    {
        $this->resetPage();
    }

    public function updatingProjectFilter(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->categoryFilter = '';
        $this->typeFilter = '';
        $this->projectFilter = '';
        $this->datePeriod = 'all';
        $this->startDate = '';
        $this->endDate = '';
        $this->resetPage();
    }

    public function updatedReceiptDate(string $value): void
    {
        if (!$this->editingId && filled($value)) {
            try {
                $this->receipt_number = LetterNumberService::generate(LetterNumberService::CODE_KWITANSI, $value);
            } catch (\Throwable) {
                // Abaikan format parsial saat mengetik
            }
        }
    }

    public function updatedCategory(string $value): void
    {
        $this->quick_payee_ref = '';
    }

    public function updatedProjectId(string $value): void
    {
        $this->unit_id = '';
        $this->selected_unit_code = '';
        $project = filled($value) ? Project::find((int) $value) : null;
        $this->selected_project_name = (string) ($project?->name ?? '');
    }

    public function updatedUnitId(string $value): void
    {
        if (trim($value) === '') {
            $this->selected_unit_code = '';

            return;
        }

        $unit = Unit::with(['project', 'officialDocument', 'activeBooking'])->find((int) $value);
        if (!$unit) {
            $this->selected_unit_code = '';

            return;
        }

        $this->project_id = (string) $unit->project_id;
        $this->selected_project_name = (string) ($unit->project?->name ?? '');
        $this->selected_unit_code = (string) $unit->code;

        $doc = $unit->officialDocument;
        $booking = $unit->activeBooking;

        if (trim($this->party_name) === '') {
            $this->party_name = (string) ($doc?->buyer_name ?: ($booking?->buyer_name ?: ''));
        }
        if (trim($this->party_phone) === '') {
            $this->party_phone = (string) ($doc?->buyer_contact ?: ($booking?->buyer_phone ?: ''));
        }
        if (trim($this->party_address) === '' && $doc?->buyer_address && $doc->buyer_address !== '-') {
            $this->party_address = (string) $doc->buyer_address;
        }
        if (trim($this->payment_for) === '') {
            $this->payment_for = 'Pembayaran Unit ' . $unit->code . ($unit->project ? ' - ' . $unit->project->name : '');
        }
    }

    public function updatedQuickPayeeRef(string $value): void
    {
        if (!str_contains($value, ':')) {
            return;
        }

        [$kind, $idStr] = explode(':', $value, 2);
        $id = (int) $idStr;
        if ($id <= 0) {
            return;
        }

        $monthLabel = now()->locale('id')->translatedFormat('F Y');

        if ($kind === 'salary') {
            $sal = EmployeeSalary::find($id);
            if ($sal) {
                $this->party_name = (string) $sal->employee_name;
                $this->payment_for = 'Pembayaran Gaji ' . ($sal->position ? $sal->position . ' - ' : '') . $sal->employee_name . ' (Periode ' . $monthLabel . ')';
                if ((float) $sal->net_salary > 0) {
                    $this->amount = $this->formatAmount((float) $sal->net_salary);
                }
                if (filled($sal->bank_name)) {
                    $this->bank_name = (string) $sal->bank_name;
                }
                if (filled($sal->bank_account_number)) {
                    $this->reference_no = (string) $sal->bank_account_number;
                }
            }
        } elseif ($kind === 'worker') {
            $worker = Worker::find($id);
            if ($worker) {
                $this->party_name = (string) $worker->name;
                $this->party_phone = (string) ($worker->phone ?? '');
                $this->party_address = (string) ($worker->address ?? '');
                $this->payment_for = 'Pembayaran Upah ' . ucfirst((string) $worker->type) . ' - ' . $worker->name;
            }
        }
    }

    private function populateSignerFromUser(User $user): void
    {
        $this->signer_name = $user->name;
        $this->signer_position = filled($user->position)
            ? (string) $user->position
            : match ($user->role) {
                'founder' => 'Direktur Utama ' . GeneralReceipt::DEFAULT_COMPANY_NAME,
                'supervisor' => 'Supervisor ' . GeneralReceipt::DEFAULT_COMPANY_NAME,
                'finance' => 'Finance ' . GeneralReceipt::DEFAULT_COMPANY_NAME,
                default => 'Admin ' . GeneralReceipt::DEFAULT_COMPANY_NAME,
            };
    }

    public function syncSignerFromLogin(): void
    {
        $user = $this->ensureAuthorized();
        $this->populateSignerFromUser($user);
        $this->dispatch('notify', [
            'type' => 'success',
            'title' => 'Disinkronkan',
            'message' => 'Data penandatangan diperbarui sesuai akun yang sedang login.',
        ]);
    }

    public function openCreateModal(): void
    {
        $user = $this->ensureAuthorized();
        $this->resetValidation();

        $this->editingId = null;
        $this->category = '';
        $this->type = 'keluar';
        $this->party_role = 'pihak_kesatu';
        $this->receipt_date = date('Y-m-d');
        $this->receipt_city = 'Pekanbaru';
        $this->receipt_number = LetterNumberService::generate(LetterNumberService::CODE_KWITANSI, $this->receipt_date);
        $this->party_name = '';
        $this->party_phone = '';
        $this->party_address = '';
        $this->project_id = '';
        $this->unit_id = '';
        $this->quick_payee_ref = '';
        $this->payment_for = '';
        $this->amount = '';
        $this->payment_method = 'Transfer Bank';
        $this->bank_name = '';
        $this->reference_no = '';
        $this->notes = '';
        $this->record_cashflow = false;
        $this->show_signature = false;
        $this->selected_project_name = '';
        $this->selected_unit_code = '';
        $this->populateSignerFromUser($user);

        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
    }

    public function editReceipt(int $id): void
    {
        $this->ensureAuthorized();
        $receipt = GeneralReceipt::with(['project', 'unit'])->findOrFail($id);
        $this->resetValidation();

        $this->editingId = $receipt->id;
        $this->receipt_number = (string) $receipt->receipt_number;
        $this->category = (string) $receipt->category_label;
        $this->type = (string) $receipt->type;
        $this->party_role = 'pihak_kesatu';
        $this->receipt_date = $receipt->receipt_date ? $receipt->receipt_date->format('Y-m-d') : date('Y-m-d');
        $this->receipt_city = (string) ($receipt->receipt_city ?: 'Pekanbaru');
        $this->party_name = (string) $receipt->party_name;
        $this->party_phone = (string) ($receipt->party_phone ?? '');
        $this->party_address = (string) ($receipt->party_address ?? '');
        $this->project_id = $receipt->project_id ? (string) $receipt->project_id : '';
        $this->unit_id = $receipt->unit_id ? (string) $receipt->unit_id : '';
        $this->quick_payee_ref = '';
        $this->payment_for = (string) $receipt->payment_for;
        $this->amount = $this->formatAmount((float) $receipt->amount);
        $this->payment_method = (string) ($receipt->payment_method ?: 'Transfer Bank');
        $this->bank_name = (string) ($receipt->bank_name ?? '');
        $this->reference_no = (string) ($receipt->reference_no ?? '');
        $this->notes = (string) ($receipt->notes ?? '');
        $this->record_cashflow = (bool) $receipt->record_cashflow;
        $this->show_signature = (bool) ($receipt->show_signature ?? false);
        $this->signer_name = (string) $receipt->signer_name;
        $this->signer_position = (string) $receipt->signer_position;
        $this->selected_project_name = (string) ($receipt->project?->name ?? '');
        $this->selected_unit_code = (string) ($receipt->unit?->code ?? '');

        $this->showModal = true;
    }

    public function openPdfPreview(string $uuid): void
    {
        $this->ensureAuthorized();
        $receipt = GeneralReceipt::where('uuid', $uuid)->firstOrFail();
        $url = route('general-receipts.pdf', $receipt->uuid) . '?v=' . now()->timestamp;

        $this->openViewerModal('pdf', $url, 'Kwitansi Pembayaran - ' . $receipt->receipt_number);
    }

    public function save(): void
    {
        $user = $this->ensureAuthorized();

        $this->validate([
            'category' => 'required|string|max:120',
            'type' => 'required|in:masuk,keluar',
            'receipt_date' => 'required|date',
            'receipt_city' => 'required|string|max:80',
            'party_name' => 'required|string|max:180',
            'party_phone' => 'nullable|string|max:40',
            'party_address' => 'nullable|string|max:500',
            'project_id' => 'nullable|exists:projects,id',
            'unit_id' => 'nullable|exists:units,id',
            'payment_for' => 'required|string|max:500',
            'payment_method' => 'required|in:' . implode(',', array_keys(GeneralReceipt::PAYMENT_METHODS)),
            'bank_name' => 'nullable|string|max:100',
            'reference_no' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:2000',
            'record_cashflow' => 'boolean',
            'show_signature' => 'boolean',
        ], [
            'category.required' => 'Kategori kwitansi wajib diisi.',
            'category.max' => 'Kategori kwitansi maksimal 120 karakter.',
            'receipt_date.required' => 'Tanggal kwitansi wajib diisi.',
            'receipt_city.required' => 'Kota penerbitan wajib diisi.',
            'party_name.required' => 'Nama pembayar / penerima wajib diisi.',
            'payment_for.required' => 'Keterangan keperluan pembayaran wajib diisi.',
        ]);

        $numericAmount = $this->parseAmount($this->amount);
        if ($numericAmount <= 0) {
            $this->addError('amount', 'Nominal pembayaran harus lebih besar dari Rp 0.');

            return;
        }

        if (!$this->editingId || trim($this->signer_name) === '') {
            $this->populateSignerFromUser($user);
        }

        $effectiveRecordCashflow = $this->canSyncCashflow() && $this->record_cashflow;
        $isUpdate = (bool) $this->editingId;

        $resolvedProjectId = filled($this->project_id) ? (int) $this->project_id : null;
        $resolvedUnitId = filled($this->unit_id) ? (int) $this->unit_id : null;
        if ($resolvedUnitId) {
            $linkedUnit = Unit::find($resolvedUnitId);
            if ($linkedUnit) {
                $resolvedProjectId = $linkedUnit->project_id;
            }
        }

        $persist = function () use ($user, $numericAmount, $effectiveRecordCashflow, $isUpdate, $resolvedProjectId, $resolvedUnitId) {
            return DB::transaction(function () use ($user, $numericAmount, $effectiveRecordCashflow, $isUpdate, $resolvedProjectId, $resolvedUnitId) {
                $payload = [
                    'category' => trim($this->category),
                    'type' => $this->type,
                    'party_role' => 'pihak_kesatu',
                    'receipt_date' => $this->receipt_date,
                    'receipt_city' => trim($this->receipt_city),
                    'party_name' => trim($this->party_name),
                    'party_phone' => filled($this->party_phone) ? trim($this->party_phone) : null,
                    'party_address' => filled($this->party_address) ? trim($this->party_address) : null,
                    'project_id' => $resolvedProjectId,
                    'unit_id' => $resolvedUnitId,
                    'payment_for' => trim($this->payment_for),
                    'amount' => $numericAmount,
                    'payment_method' => $this->payment_method,
                    'bank_name' => filled($this->bank_name) ? trim($this->bank_name) : null,
                    'reference_no' => filled($this->reference_no) ? trim($this->reference_no) : null,
                    'notes' => filled($this->notes) ? trim($this->notes) : null,
                    'record_cashflow' => $effectiveRecordCashflow,
                    'show_signature' => $this->show_signature,
                    'signer_name' => $this->signer_name,
                    'signer_position' => $this->signer_position,
                ];

                if ($isUpdate) {
                    $receipt = GeneralReceipt::findOrFail($this->editingId);
                    if (!$this->canSyncCashflow()) {
                        $payload['record_cashflow'] = (bool) $receipt->record_cashflow;
                    }
                    $receipt->update($payload);
                } else {
                    $payload['receipt_number'] = LetterNumberService::generate(LetterNumberService::CODE_KWITANSI, $this->receipt_date);
                    $payload['created_by'] = $user->id;
                    $receipt = GeneralReceipt::create($payload);
                }

                if ($this->canSyncCashflow()) {
                    $existingCashflow = CashflowTransaction::where('reference_type', GeneralReceipt::class)
                        ->where('reference_id', $receipt->id)
                        ->first();

                    if ($effectiveRecordCashflow && $numericAmount > 0) {
                        $cfPayload = [
                            'project_id' => $receipt->project_id,
                            'unit_id' => $receipt->unit_id,
                            'type' => $receipt->type,
                            'category' => $receipt->cashflowCategory(),
                            'amount' => $numericAmount,
                            'transaction_date' => $this->receipt_date,
                            'description' => "Kwitansi [{$receipt->receipt_number}]: {$receipt->party_name} - {$receipt->payment_for}",
                            'reference_type' => GeneralReceipt::class,
                            'reference_id' => $receipt->id,
                            'created_by' => $existingCashflow?->created_by ?? $user->id,
                        ];

                        if ($existingCashflow) {
                            $existingCashflow->update($cfPayload);
                        } else {
                            CashflowTransaction::create($cfPayload);
                        }
                    } elseif ($existingCashflow) {
                        $existingCashflow->delete();
                    }
                }

                return $receipt;
            });
        };

        $savedReceipt = $isUpdate
            ? $persist()
            : LetterNumberService::withLock($this->receipt_date, $persist);

        ActivityLogger::log(
            $isUpdate ? 'GENERAL_RECEIPT_UPDATED' : 'GENERAL_RECEIPT_CREATED',
            "Pengguna {$user->name} ({$user->role}) " . ($isUpdate ? 'memperbarui' : 'menerbitkan') . " Kwitansi Umum ({$savedReceipt->receipt_number}) kategori {$savedReceipt->category_label} untuk {$savedReceipt->party_name} sebesar Rp " . number_format($numericAmount, 0, ',', '.') . '.'
        );

        $this->showModal = false;
        $this->editingId = null;

        $this->dispatch('notify', [
            'type' => 'success',
            'title' => $isUpdate ? 'Diperbarui!' : 'Kwitansi Diterbitkan!',
            'message' => $isUpdate
                ? "Kwitansi {$savedReceipt->receipt_number} berhasil diperbarui."
                : "Kwitansi {$savedReceipt->receipt_number} berhasil diterbitkan & siap dicetak.",
        ]);

        if (!$isUpdate) {
            $this->openPdfPreview($savedReceipt->uuid);
        }
    }

    public function deleteReceipt(int $id): void
    {
        $user = $this->ensureAuthorized();
        if (!$user->isSuperAdmin()) {
            $this->dispatch('notify', [
                'type' => 'error',
                'title' => 'Akses Ditolak',
                'message' => 'Hanya Founder / Supervisor yang berhak menghapus arsip Kwitansi Umum.',
            ]);

            return;
        }

        $receipt = GeneralReceipt::findOrFail($id);
        $number = $receipt->receipt_number;
        $party = $receipt->party_name;

        DB::transaction(function () use ($receipt) {
            CashflowTransaction::where('reference_type', GeneralReceipt::class)
                ->where('reference_id', $receipt->id)
                ->delete();

            $receipt->delete();
        });

        ActivityLogger::log(
            'GENERAL_RECEIPT_DELETED',
            "Pengguna {$user->name} menghapus arsip Kwitansi Umum ({$number}) atas nama {$party} beserta mutasi kas terkait."
        );

        $this->dispatch('notify', [
            'type' => 'success',
            'title' => 'Dihapus',
            'message' => "Arsip Kwitansi {$number} berhasil dihapus.",
        ]);
    }

    private function parseAmount(mixed $value): float
    {
        if (is_numeric($value)) {
            return max(0.0, (float) $value);
        }

        $raw = trim((string) $value);
        if ($raw === '') {
            return 0.0;
        }

        if (preg_match('/^\d+\.\d{1,2}$/', $raw)) {
            return max(0.0, (float) $raw);
        }

        $digits = preg_replace('/[^0-9]/', '', $raw);

        return $digits !== '' ? (float) $digits : 0.0;
    }

    private function formatAmount(float $value): string
    {
        return number_format(round($value), 0, ',', '.');
    }

    public function render()
    {
        $this->ensureAuthorized();

        $query = GeneralReceipt::with(['project:id,name', 'unit:id,code', 'creator:id,name']);

        if ($this->search !== '') {
            $s = '%' . trim($this->search) . '%';
            $query->where(function ($q) use ($s) {
                $q->where('receipt_number', 'like', $s)
                    ->orWhere('category', 'like', $s)
                    ->orWhere('party_name', 'like', $s)
                    ->orWhere('party_phone', 'like', $s)
                    ->orWhere('payment_for', 'like', $s)
                    ->orWhere('reference_no', 'like', $s)
                    ->orWhere('notes', 'like', $s)
                    ->orWhereHas('unit', fn ($uq) => $uq->where('code', 'like', $s))
                    ->orWhereHas('project', fn ($pq) => $pq->where('name', 'like', $s));
            });
        }

        if ($this->categoryFilter !== '') {
            $query->where('category', $this->categoryFilter);
        }

        if ($this->typeFilter !== '') {
            $query->where('type', $this->typeFilter);
        }

        if ($this->projectFilter !== '') {
            $query->where('project_id', (int) $this->projectFilter);
        }

        if ($this->datePeriod !== 'all') {
            $this->applyDatePeriodFilter($query, 'receipt_date');
        }

        $kpi = (clone $query)
            ->setEagerLoads([])
            ->selectRaw("
                COUNT(*) as total_count,
                COALESCE(SUM(CASE WHEN type = 'masuk' THEN amount ELSE 0 END), 0) as total_masuk,
                COALESCE(SUM(CASE WHEN type = 'keluar' THEN amount ELSE 0 END), 0) as total_keluar
            ")
            ->first();

        $receipts = $query->latest('receipt_date')->latest('id')->paginate(12);
        $projects = Project::orderBy('name')->get(['id', 'name']);

        $availableUnits = ($this->showModal && filled($this->project_id))
            ? Unit::where('project_id', (int) $this->project_id)->orderBy('code')->get(['id', 'project_id', 'code', 'status'])
            : collect();

        $employeeSalaries = $this->showModal
            ? EmployeeSalary::orderBy('employee_name')->get(['id', 'employee_name', 'position', 'net_salary'])
            : collect();

        $workers = $this->showModal
            ? Worker::where('status', 'active')->orderBy('name')->get(['id', 'name', 'type'])
            : collect();

        $filterCategories = GeneralReceipt::CATEGORIES;
        $storedCategories = GeneralReceipt::query()
            ->select('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        foreach ($storedCategories as $storedCat) {
            $storedCat = trim((string) $storedCat);
            if ($storedCat !== '' && !array_key_exists($storedCat, $filterCategories)) {
                $filterCategories[$storedCat] = $storedCat;
            }
        }

        return view('livewire.general-receipts.index', [
            'receipts' => $receipts,
            'projects' => $projects,
            'availableUnits' => $availableUnits,
            'employeeSalaries' => $employeeSalaries,
            'workers' => $workers,
            'categories' => $filterCategories,
            'presetCategories' => array_values(GeneralReceipt::CATEGORIES),
            'types' => GeneralReceipt::TYPES,
            'paymentMethods' => GeneralReceipt::PAYMENT_METHODS,
            'totalCount' => (int) ($kpi->total_count ?? 0),
            'totalMasuk' => (float) ($kpi->total_masuk ?? 0),
            'totalKeluar' => (float) ($kpi->total_keluar ?? 0),
            'canSyncCashflow' => $this->canSyncCashflow(),
        ])->layout('components.layouts.app', ['title' => 'Kwitansi Pembayaran Umum']);
    }
}

