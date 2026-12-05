<?php

namespace App\Livewire\StandingInstructions;

use App\Livewire\Traits\WithMediaViewer;
use App\Models\StandingInstruction;
use App\Models\StandingInstructionItem;
use App\Models\Unit;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Support\TerbilangHelper;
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

    protected $queryString = [
        'search' => ['except' => ''],
        'datePeriod' => ['except' => 'all'],
        'startDate' => ['except' => ''],
        'endDate' => ['except' => ''],
    ];

    // Modal state
    public bool $showModal = false;
    public ?int $editingId = null;

    // Header & Meta fields
    public string $letter_number = '';
    public string $letter_city = 'Pekanbaru';
    public string $letter_date = '';

    // Signer snapshot (auto-populated from logged-in Founder)
    public string $signer_name = '';
    public string $signer_position = '';
    public string $signer_address = '';

    // Bank & transfer details
    public string $source_bank_name = StandingInstruction::DEFAULT_SOURCE_BANK_NAME;
    public string $source_account_number = StandingInstruction::DEFAULT_SOURCE_ACCOUNT_NUMBER;
    public string $source_account_name = StandingInstruction::DEFAULT_SOURCE_ACCOUNT_NAME;
    public bool $use_custom_paragraph_amount = false;
    public $paragraph_amount = '';
    public string $purpose_description = StandingInstruction::DEFAULT_PURPOSE;
    public string $dest_account_name = StandingInstruction::DEFAULT_DEST_ACCOUNT_NAME;
    public string $dest_bank_name = StandingInstruction::DEFAULT_DEST_BANK_NAME;
    public string $dest_account_number = StandingInstruction::DEFAULT_DEST_ACCOUNT_NUMBER;

    // Bank approvers
    public string $approver_1_institution = StandingInstruction::DEFAULT_APPROVER_1_INSTITUTION;
    public string $approver_1_name = '';
    public string $approver_1_title = StandingInstruction::DEFAULT_APPROVER_1_TITLE;
    public string $approver_2_institution = StandingInstruction::DEFAULT_APPROVER_2_INSTITUTION;
    public string $approver_2_name = StandingInstruction::DEFAULT_APPROVER_2_NAME;
    public string $approver_2_title = StandingInstruction::DEFAULT_APPROVER_2_TITLE;
    public string $notes = '';

    // Dynamic consumer rows
    public array $items = [];

    // Quick-pick unit helper
    public string $selected_unit_id = '';

    protected function ensureFounder(): User
    {
        /** @var User|null $user */
        $user = auth()->user();
        if (!$user || !$user->isFounder()) {
            abort(403, 'Akses ditolak. Menu Surat Pemindahbukuan hanya dapat diakses oleh Founder (Admin Utama).');
        }

        return $user;
    }

    public function mount(): void
    {
        $this->ensureFounder();
        $this->letter_date = now()->toDateString();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->datePeriod = 'all';
        $this->startDate = '';
        $this->endDate = '';
        $this->resetPage();
    }

    protected function fillSignerFromUser(User $user): void
    {
        $this->signer_name = trim((string) $user->name);
        $this->signer_position = trim((string) ($user->position ?: 'Direktur PT. ATLANTIK PERKASA ABADI'));
        $this->signer_address = trim((string) ($user->address ?: 'Jl. Harapan Raya Kunto Darusalam Pekanbaru - Riau'));
    }

    public function syncSignerFromLogin(): void
    {
        $user = $this->ensureFounder();
        $this->fillSignerFromUser($user);
        $this->dispatch('notify', [
            'type' => 'success',
            'title' => 'Disinkronkan',
            'message' => 'Data pembuat surat telah diperbarui dari akun login saat ini.',
        ]);
    }

    public function openCreateModal(): void
    {
        $user = $this->ensureFounder();
        $this->resetValidation();
        $this->editingId = null;

        $this->letter_date = now()->toDateString();
        $this->letter_city = 'Pekanbaru';
        $this->letter_number = StandingInstruction::generateDefaultLetterNumber($this->letter_date);

        $this->fillSignerFromUser($user);

        $this->source_bank_name = StandingInstruction::DEFAULT_SOURCE_BANK_NAME;
        $this->source_account_number = StandingInstruction::DEFAULT_SOURCE_ACCOUNT_NUMBER;
        $this->source_account_name = StandingInstruction::DEFAULT_SOURCE_ACCOUNT_NAME;
        $this->use_custom_paragraph_amount = false;
        $this->paragraph_amount = '';
        $this->purpose_description = StandingInstruction::DEFAULT_PURPOSE;
        $this->dest_account_name = StandingInstruction::DEFAULT_DEST_ACCOUNT_NAME;
        $this->dest_bank_name = StandingInstruction::DEFAULT_DEST_BANK_NAME;
        $this->dest_account_number = StandingInstruction::DEFAULT_DEST_ACCOUNT_NUMBER;

        $this->approver_1_institution = StandingInstruction::DEFAULT_APPROVER_1_INSTITUTION;
        $this->approver_1_name = '';
        $this->approver_1_title = StandingInstruction::DEFAULT_APPROVER_1_TITLE;
        $this->approver_2_institution = StandingInstruction::DEFAULT_APPROVER_2_INSTITUTION;
        $this->approver_2_name = StandingInstruction::DEFAULT_APPROVER_2_NAME;
        $this->approver_2_title = StandingInstruction::DEFAULT_APPROVER_2_TITLE;
        $this->notes = '';

        $this->selected_unit_id = '';
        $this->items = [
            $this->blankItemRow(),
        ];

        $this->showModal = true;
    }

    public function editInstruction(int $id): void
    {
        $this->ensureFounder();
        $instruction = StandingInstruction::with('items')->findOrFail($id);

        $this->resetValidation();
        $this->editingId = $instruction->id;
        $this->letter_number = $instruction->letter_number;
        $this->letter_city = $instruction->letter_city ?: 'Pekanbaru';
        $this->letter_date = $instruction->letter_date ? $instruction->letter_date->format('Y-m-d') : now()->toDateString();

        $this->signer_name = $instruction->signer_name;
        $this->signer_position = $instruction->signer_position;
        $this->signer_address = $instruction->signer_address;

        $this->source_bank_name = $instruction->source_bank_name;
        $this->source_account_number = $instruction->source_account_number;
        $this->source_account_name = $instruction->source_account_name;
        $this->use_custom_paragraph_amount = (bool) $instruction->use_custom_paragraph_amount;
        $this->paragraph_amount = $instruction->use_custom_paragraph_amount && (float) $instruction->paragraph_amount > 0
            ? number_format((int) round((float) $instruction->paragraph_amount), 0, ',', '.')
            : '';
        $this->purpose_description = $instruction->purpose_description;
        $this->dest_account_name = $instruction->dest_account_name;
        $this->dest_bank_name = $instruction->dest_bank_name;
        $this->dest_account_number = $instruction->dest_account_number;

        $this->approver_1_institution = $instruction->approver_1_institution ?? '';
        $this->approver_1_name = $instruction->approver_1_name ?? '';
        $this->approver_1_title = $instruction->approver_1_title ?? '';
        $this->approver_2_institution = $instruction->approver_2_institution ?? '';
        $this->approver_2_name = $instruction->approver_2_name ?? '';
        $this->approver_2_title = $instruction->approver_2_title ?? '';
        $this->notes = $instruction->notes ?? '';

        $this->selected_unit_id = '';
        $this->items = $instruction->items->map(function (StandingInstructionItem $item) {
            return [
                'unit_id' => $item->unit_id,
                'consumer_name' => $item->consumer_name,
                'block_number' => $item->block_number,
                'shm_imb_number' => $item->shm_imb_number ?: '-',
                'transfer_amount' => (float) $item->transfer_amount > 0
                    ? number_format((int) round((float) $item->transfer_amount), 0, ',', '.')
                    : '',
            ];
        })->values()->all();

        if (empty($this->items)) {
            $this->items = [$this->blankItemRow()];
        }

        $this->showModal = true;
    }

    public function duplicateInstruction(int $id): void
    {
        $user = $this->ensureFounder();
        $source = StandingInstruction::with('items')->findOrFail($id);

        $this->resetValidation();
        $this->editingId = null;
        $this->letter_date = now()->toDateString();
        $this->letter_city = $source->letter_city ?: 'Pekanbaru';
        $this->letter_number = StandingInstruction::generateDefaultLetterNumber($this->letter_date);

        // Pembuat surat selalu diambil otomatis dari akun login saat buat baru
        $this->fillSignerFromUser($user);

        $this->source_bank_name = $source->source_bank_name;
        $this->source_account_number = $source->source_account_number;
        $this->source_account_name = $source->source_account_name;
        $this->use_custom_paragraph_amount = (bool) $source->use_custom_paragraph_amount;
        $this->paragraph_amount = $source->use_custom_paragraph_amount && (float) $source->paragraph_amount > 0
            ? number_format((int) round((float) $source->paragraph_amount), 0, ',', '.')
            : '';
        $this->purpose_description = $source->purpose_description;
        $this->dest_account_name = $source->dest_account_name;
        $this->dest_bank_name = $source->dest_bank_name;
        $this->dest_account_number = $source->dest_account_number;

        $this->approver_1_institution = $source->approver_1_institution ?? '';
        $this->approver_1_name = $source->approver_1_name ?? '';
        $this->approver_1_title = $source->approver_1_title ?? '';
        $this->approver_2_institution = $source->approver_2_institution ?? '';
        $this->approver_2_name = $source->approver_2_name ?? '';
        $this->approver_2_title = $source->approver_2_title ?? '';
        $this->notes = $source->notes ?? '';

        $this->selected_unit_id = '';
        $this->items = [$this->blankItemRow()];

        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->editingId = null;
        $this->resetValidation();
    }

    protected function blankItemRow(): array
    {
        return [
            'unit_id' => null,
            'consumer_name' => '',
            'block_number' => '',
            'shm_imb_number' => '-',
            'transfer_amount' => '',
        ];
    }

    public function addItem(): void
    {
        $this->ensureFounder();
        $this->items[] = $this->blankItemRow();
    }

    public function addUnitAsItem(): void
    {
        $this->ensureFounder();
        if (!$this->selected_unit_id) {
            return;
        }

        $unit = Unit::with(['officialDocument', 'activeBooking', 'bookings'])
            ->find((int) $this->selected_unit_id);

        if (!$unit) {
            return;
        }

        $buyerName = $unit->officialDocument?->buyer_name
            ?? $unit->activeBooking?->buyer_name
            ?? $unit->bookings->sortByDesc('id')->first()?->buyer_name
            ?? '';

        $newRow = [
            'unit_id' => $unit->id,
            'consumer_name' => $buyerName,
            'block_number' => $unit->code,
            'shm_imb_number' => '-',
            'transfer_amount' => '',
        ];

        // Replace single untouched blank row if present
        if (
            count($this->items) === 1
            && trim((string) ($this->items[0]['consumer_name'] ?? '')) === ''
            && trim((string) ($this->items[0]['block_number'] ?? '')) === ''
            && $this->parseAmount($this->items[0]['transfer_amount'] ?? 0) <= 0
        ) {
            $this->items[0] = $newRow;
        } else {
            $this->items[] = $newRow;
        }

        $this->selected_unit_id = '';
    }

    public function removeItem(int $index): void
    {
        $this->ensureFounder();
        if (!isset($this->items[$index])) {
            return;
        }

        unset($this->items[$index]);
        $this->items = array_values($this->items);

        if (empty($this->items)) {
            $this->items = [$this->blankItemRow()];
        }
    }

    protected function parseAmount($value): float
    {
        if (is_int($value) || is_float($value)) {
            return max(0.0, (float) $value);
        }

        $raw = trim((string) $value);
        if ($raw === '') {
            return 0.0;
        }

        // Strip Rp prefix, trailing ,- and thousand separators
        $cleaned = preg_replace('/[^0-9]/', '', $raw);

        return $cleaned !== '' ? (float) $cleaned : 0.0;
    }

    public function getTotalTransferAmountProperty(): float
    {
        $sum = 0.0;
        foreach ($this->items as $row) {
            $sum += $this->parseAmount($row['transfer_amount'] ?? 0);
        }

        return $sum;
    }

    public function getEffectiveParagraphAmountProperty(): float
    {
        if ($this->use_custom_paragraph_amount) {
            return $this->parseAmount($this->paragraph_amount);
        }

        return $this->totalTransferAmount;
    }

    public function getParagraphTerbilangProperty(): string
    {
        return TerbilangHelper::rupiah($this->effectiveParagraphAmount);
    }

    public function save(): void
    {
        $user = $this->ensureFounder();

        // Normalize item amounts before validation
        $normalizedItems = [];
        foreach ($this->items as $idx => $row) {
            $normalizedItems[$idx] = [
                'unit_id' => !empty($row['unit_id']) ? (int) $row['unit_id'] : null,
                'consumer_name' => trim((string) ($row['consumer_name'] ?? '')),
                'block_number' => trim((string) ($row['block_number'] ?? '')),
                'shm_imb_number' => trim((string) ($row['shm_imb_number'] ?? '')) ?: '-',
                'transfer_amount' => $this->parseAmount($row['transfer_amount'] ?? 0),
            ];
        }
        $this->items = array_map(function ($row) {
            $row['transfer_amount'] = $row['transfer_amount'] > 0 ? (string) (int) round($row['transfer_amount']) : '';
            return $row;
        }, $normalizedItems);

        if ($this->use_custom_paragraph_amount) {
            $parsedParagraph = $this->parseAmount($this->paragraph_amount);
            $this->paragraph_amount = $parsedParagraph > 0 ? (string) (int) round($parsedParagraph) : '';
        }

        $rules = [
            'letter_number' => 'required|string|max:120',
            'letter_city' => 'required|string|max:80',
            'letter_date' => 'required|date',
            'source_bank_name' => 'required|string|max:255',
            'source_account_number' => 'required|string|max:100',
            'source_account_name' => 'required|string|max:255',
            'purpose_description' => 'required|string|max:255',
            'dest_account_name' => 'required|string|max:255',
            'dest_bank_name' => 'required|string|max:150',
            'dest_account_number' => 'required|string|max:100',
            'items' => 'required|array|min:1',
            'items.*.consumer_name' => 'required|string|max:255',
            'items.*.block_number' => 'required|string|max:80',
            'items.*.shm_imb_number' => 'nullable|string|max:120',
            'items.*.transfer_amount' => 'required|numeric|min:1',
        ];

        if ($this->use_custom_paragraph_amount) {
            $rules['paragraph_amount'] = 'required|numeric|min:1';
        }

        $messages = [
            'letter_number.required' => 'Nomor surat wajib diisi.',
            'letter_city.required' => 'Kota penerbitan surat wajib diisi.',
            'letter_date.required' => 'Tanggal surat wajib diisi.',
            'items.required' => 'Minimal harus ada 1 konsumen akad pada tabel.',
            'items.*.consumer_name.required' => 'Nama konsumen wajib diisi.',
            'items.*.block_number.required' => 'Blok-No unit wajib diisi.',
            'items.*.transfer_amount.required' => 'Nominal dana transfer wajib diisi.',
            'items.*.transfer_amount.min' => 'Nominal dana transfer harus lebih dari Rp 0.',
            'paragraph_amount.required' => 'Nominal khusus paragraf wajib diisi jika opsi manual diaktifkan.',
            'paragraph_amount.min' => 'Nominal khusus paragraf harus lebih dari Rp 0.',
        ];

        $this->validate($rules, $messages);

        $totalAmount = array_sum(array_column($normalizedItems, 'transfer_amount'));
        $paragraphAmount = $this->use_custom_paragraph_amount
            ? $this->parseAmount($this->paragraph_amount)
            : $totalAmount;

        // Untuk surat baru, pembuat surat otomatis diambil dari user yang login
        if (!$this->editingId) {
            $this->fillSignerFromUser($user);
        }

        $instruction = DB::transaction(function () use ($user, $normalizedItems, $totalAmount, $paragraphAmount) {
            $payload = [
                'letter_number' => trim($this->letter_number),
                'letter_city' => trim($this->letter_city),
                'letter_date' => $this->letter_date,
                'signer_name' => $this->signer_name,
                'signer_position' => $this->signer_position,
                'signer_address' => $this->signer_address,
                'source_bank_name' => trim($this->source_bank_name),
                'source_account_number' => trim($this->source_account_number),
                'source_account_name' => trim($this->source_account_name),
                'use_custom_paragraph_amount' => $this->use_custom_paragraph_amount,
                'paragraph_amount' => $paragraphAmount,
                'total_amount' => $totalAmount,
                'purpose_description' => trim($this->purpose_description),
                'dest_account_name' => trim($this->dest_account_name),
                'dest_bank_name' => trim($this->dest_bank_name),
                'dest_account_number' => trim($this->dest_account_number),
                'approver_1_institution' => trim($this->approver_1_institution) ?: null,
                'approver_1_name' => trim($this->approver_1_name) ?: null,
                'approver_1_title' => trim($this->approver_1_title) ?: null,
                'approver_2_institution' => trim($this->approver_2_institution) ?: null,
                'approver_2_name' => trim($this->approver_2_name) ?: null,
                'approver_2_title' => trim($this->approver_2_title) ?: null,
                'notes' => trim($this->notes) ?: null,
            ];

            if ($this->editingId) {
                $record = StandingInstruction::findOrFail($this->editingId);
                $record->update($payload);
                $record->items()->delete();
            } else {
                $payload['created_by'] = $user->id;
                $record = StandingInstruction::create($payload);
            }

            foreach ($normalizedItems as $order => $row) {
                $record->items()->create([
                    'unit_id' => $row['unit_id'],
                    'sort_order' => $order + 1,
                    'consumer_name' => $row['consumer_name'],
                    'block_number' => $row['block_number'],
                    'shm_imb_number' => $row['shm_imb_number'] ?: '-',
                    'transfer_amount' => $row['transfer_amount'],
                ]);
            }

            return $record;
        });

        $consumerCount = count($normalizedItems);
        if ($this->editingId) {
            ActivityLogger::log(
                'STANDING_INSTRUCTION_UPDATED',
                "Founder ({$user->name}) memperbarui Surat Pemindahbukuan #{$instruction->letter_number} ({$consumerCount} konsumen, Total Rp " . number_format($totalAmount, 0, ',', '.') . ")."
            );
            $msg = "Surat Pemindahbukuan {$instruction->letter_number} berhasil diperbarui.";
        } else {
            ActivityLogger::log(
                'STANDING_INSTRUCTION_CREATED',
                "Founder ({$user->name}) menerbitkan Surat Pemindahbukuan baru #{$instruction->letter_number} ({$consumerCount} konsumen, Total Rp " . number_format($totalAmount, 0, ',', '.') . ")."
            );
            $msg = "Surat Pemindahbukuan {$instruction->letter_number} berhasil dibuat.";
        }

        session()->flash('success', $msg);
        $this->dispatch('notify', ['type' => 'success', 'title' => 'Berhasil', 'message' => $msg]);
        $this->closeModal();
    }

    public function deleteInstruction(int $id): void
    {
        $user = $this->ensureFounder();
        $instruction = StandingInstruction::findOrFail($id);
        $num = $instruction->letter_number;
        $instruction->delete();

        ActivityLogger::log(
            'STANDING_INSTRUCTION_DELETED',
            "Founder ({$user->name}) menghapus Surat Pemindahbukuan #{$num}."
        );

        $msg = "Surat Pemindahbukuan {$num} berhasil dihapus.";
        session()->flash('success', $msg);
        $this->dispatch('notify', ['type' => 'success', 'title' => 'Dihapus', 'message' => $msg]);
    }

    public function openPdfPreview(string $uuid): void
    {
        $this->ensureFounder();
        $instruction = StandingInstruction::where('uuid', $uuid)->firstOrFail();

        $this->openViewerModal(
            'pdf',
            route('standing-instructions.pdf', $instruction->uuid) . '?v=' . now()->timestamp,
            'Surat Pemindahbukuan - ' . $instruction->letter_number
        );
    }

    public function render()
    {
        $this->ensureFounder();

        $query = StandingInstruction::with(['items', 'creator']);

        if ($this->search !== '') {
            $term = '%' . trim($this->search) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('letter_number', 'like', $term)
                    ->orWhere('signer_name', 'like', $term)
                    ->orWhere('source_bank_name', 'like', $term)
                    ->orWhere('dest_bank_name', 'like', $term)
                    ->orWhere('source_account_number', 'like', $term)
                    ->orWhere('dest_account_number', 'like', $term)
                    ->orWhereHas('items', function ($iq) use ($term) {
                        $iq->where('consumer_name', 'like', $term)
                            ->orWhere('block_number', 'like', $term)
                            ->orWhere('shm_imb_number', 'like', $term);
                    });
            });
        }

        if ($this->datePeriod !== 'all') {
            $this->applyDatePeriodFilter($query, 'letter_date');
        }

        $instructions = $query->latest('letter_date')->latest('id')->paginate(12);

        $totalDocuments = StandingInstruction::count();
        $totalConsumers = StandingInstructionItem::count();
        $totalTransferred = (float) StandingInstruction::sum('total_amount');

        // Load units for quick-pick only when modal is open to keep index query lightweight
        $selectableUnits = $this->showModal
            ? Unit::with(['project', 'officialDocument', 'activeBooking', 'bookings'])
                ->where('category', '!=', 'infrastruktur')
                ->where('status', '!=', 'infrastruktur')
                ->orderBy('project_id')
                ->orderBy('code')
                ->get()
            : collect();

        return view('livewire.standing-instructions.index', [
            'instructions' => $instructions,
            'totalDocuments' => $totalDocuments,
            'totalConsumers' => $totalConsumers,
            'totalTransferred' => $totalTransferred,
            'selectableUnits' => $selectableUnits,
            'totalTransferAmount' => $this->totalTransferAmount,
            'effectiveParagraphAmount' => $this->effectiveParagraphAmount,
            'paragraphTerbilang' => $this->paragraphTerbilang,
        ])->layout('components.layouts.app', ['title' => 'Surat Pemindahbukuan']);
    }
}

