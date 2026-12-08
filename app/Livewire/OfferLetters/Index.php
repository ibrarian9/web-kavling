<?php

namespace App\Livewire\OfferLetters;

use App\Livewire\Traits\WithMediaViewer;
use App\Models\OfferLetter;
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
    public string $categoryFilter = '';

    protected $queryString = [
        'search' => ['except' => ''],
        'categoryFilter' => ['except' => ''],
        'datePeriod' => ['except' => 'all'],
        'startDate' => ['except' => ''],
        'endDate' => ['except' => ''],
    ];

    // Modal Form State
    public bool $showModal = false;
    public ?int $editingId = null;

    public string $letter_number = '';
    public string $document_title = 'PENAWARAN HARGA';
    public string $category = 'Kavling';
    public string $letter_city = 'Pekanbaru';
    public string $letter_date = '';
    public string $attachment = '-';
    public string $subject = '';
    public string $recipient_name = '';
    public string $recipient_title = '';
    public string $recipient_address = '';
    public string $opening_paragraph = '';
    public string $closing_paragraph = '';
    public bool $show_total_row = true;
    public string $notes = '';

    // Penandatangan (otomatis dari Founder yang sedang login)
    public string $signer_name = '';
    public string $signer_position = '';
    public string $signer_phone = '';

    // Daftar Item Penawaran
    public array $items = [];
    public string $selected_unit_id = '';

    private function ensureFounder(): User
    {
        $user = auth()->user();
        if (!$user || !$user->isFounder()) {
            abort(403, 'Akses ditolak. Menu Surat Penawaran hanya dapat diakses oleh Founder (Admin Utama).');
        }

        return $user;
    }

    public function mount(): void
    {
        $this->ensureFounder();
        $this->letter_date = date('Y-m-d');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->categoryFilter = '';
        $this->datePeriod = 'all';
        $this->startDate = '';
        $this->endDate = '';
        $this->resetPage();
    }

    public function updatedLetterDate(string $value): void
    {
        if (!$this->editingId && filled($value)) {
            try {
                $this->letter_number = OfferLetter::generateDefaultLetterNumber($value);
            } catch (\Throwable) {
                // Abaikan format tanggal parsial saat pengguna sedang mengetik
            }
        }
    }

    public function updatedCategory(string $value): void
    {
        $this->syncDefaultsForCategory($value);
    }

    public function selectCategoryPreset(string $label): void
    {
        $this->ensureFounder();
        $this->category = $label;
        $this->syncDefaultsForCategory($label);
    }

    private function syncDefaultsForCategory(string $value): void
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            return;
        }

        $defaultSubjects = array_map(
            fn (string $key) => OfferLetter::defaultSubjectForCategory($key),
            array_keys(OfferLetter::CATEGORIES)
        );
        $currentSubject = trim($this->subject);
        if (
            $currentSubject === ''
            || in_array($currentSubject, $defaultSubjects, true)
            || str_starts_with($currentSubject, 'Pengajuan Penawaran Harga ')
        ) {
            $this->subject = OfferLetter::defaultSubjectForCategory($trimmed);
        }

        $defaultOpenings = array_map(
            fn (string $key) => OfferLetter::defaultOpeningForCategory($key),
            array_keys(OfferLetter::CATEGORIES)
        );
        $currentOpening = trim($this->opening_paragraph);
        if (
            $currentOpening === ''
            || in_array($currentOpening, $defaultOpenings, true)
            || str_starts_with($currentOpening, 'Melalui surat ini, kami dari PT. Atlantik Perkasa Abadi bermaksud mengajukan penawaran harga terkait ')
        ) {
            $this->opening_paragraph = OfferLetter::defaultOpeningForCategory($trimmed);
        }
    }

    private function populateSignerFromUser(User $user): void
    {
        $this->signer_name = $user->name;
        $this->signer_position = filled($user->position)
            ? (string) $user->position
            : 'Direktur ' . OfferLetter::DEFAULT_COMPANY_NAME;
        $this->signer_phone = filled($user->phone)
            ? (string) $user->phone
            : OfferLetter::DEFAULT_COMPANY_PHONE;
    }

    public function syncSignerFromLogin(): void
    {
        $user = $this->ensureFounder();
        $this->populateSignerFromUser($user);
        $this->dispatch('notify', [
            'type' => 'success',
            'title' => 'Disinkronkan',
            'message' => 'Data penandatangan diperbarui sesuai akun Founder yang sedang login.',
        ]);
    }

    public function openCreateModal(): void
    {
        $user = $this->ensureFounder();
        $this->resetValidation();

        $this->editingId = null;
        $this->category = 'Kavling';
        $this->document_title = 'PENAWARAN HARGA';
        $this->letter_city = 'Pekanbaru';
        $this->letter_date = date('Y-m-d');
        $this->letter_number = OfferLetter::generateDefaultLetterNumber($this->letter_date);
        $this->attachment = '-';
        $this->subject = OfferLetter::defaultSubjectForCategory($this->category);
        $this->recipient_name = '';
        $this->recipient_title = '';
        $this->recipient_address = '';
        $this->opening_paragraph = OfferLetter::defaultOpeningForCategory($this->category);
        $this->closing_paragraph = OfferLetter::defaultClosing();
        $this->show_total_row = true;
        $this->notes = '';
        $this->populateSignerFromUser($user);
        $this->selected_unit_id = '';
        $this->items = [$this->blankItem()];
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
    }

    public function editOffer(int $id): void
    {
        $this->ensureFounder();
        $offer = OfferLetter::with('items')->findOrFail($id);
        $this->resetValidation();

        $this->editingId = $offer->id;
        $this->letter_number = (string) $offer->letter_number;
        $this->document_title = (string) ($offer->document_title ?: 'PENAWARAN HARGA');
        $this->category = $offer->category_label;
        $this->letter_city = (string) ($offer->letter_city ?: 'Pekanbaru');
        $this->letter_date = $offer->letter_date ? $offer->letter_date->format('Y-m-d') : date('Y-m-d');
        $this->attachment = (string) ($offer->attachment ?: '-');
        $this->subject = (string) $offer->subject;
        $this->recipient_name = (string) $offer->recipient_name;
        $this->recipient_title = (string) ($offer->recipient_title ?? '');
        $this->recipient_address = (string) ($offer->recipient_address ?? '');
        $this->opening_paragraph = (string) $offer->opening_paragraph;
        $this->closing_paragraph = (string) $offer->closing_paragraph;
        $this->show_total_row = (bool) $offer->show_total_row;
        $this->notes = (string) ($offer->notes ?? '');
        $this->signer_name = (string) $offer->signer_name;
        $this->signer_position = (string) $offer->signer_position;
        $this->signer_phone = (string) ($offer->signer_phone ?? '');
        $this->selected_unit_id = '';

        $this->items = $offer->items->map(fn ($item) => [
            'unit_id' => $item->unit_id,
            'description' => (string) $item->description,
            'specification' => (string) ($item->specification ?? ''),
            'price' => $this->formatAmount((float) $item->price),
            'unit_label' => (string) ($item->unit_label ?? '1 Unit'),
        ])->values()->toArray();

        if (empty($this->items)) {
            $this->items = [$this->blankItem()];
        }

        $this->showModal = true;
    }

    public function duplicateOffer(int $id): void
    {
        $user = $this->ensureFounder();
        $offer = OfferLetter::with('items')->findOrFail($id);
        $this->resetValidation();

        $this->editingId = null;
        $this->letter_date = date('Y-m-d');
        $this->letter_number = OfferLetter::generateDefaultLetterNumber($this->letter_date);
        $this->document_title = (string) ($offer->document_title ?: 'PENAWARAN HARGA');
        $this->category = $offer->category_label;
        $this->letter_city = (string) ($offer->letter_city ?: 'Pekanbaru');
        $this->attachment = (string) ($offer->attachment ?: '-');
        $this->subject = (string) $offer->subject;
        $this->recipient_name = (string) $offer->recipient_name;
        $this->recipient_title = (string) ($offer->recipient_title ?? '');
        $this->recipient_address = (string) ($offer->recipient_address ?? '');
        $this->opening_paragraph = (string) $offer->opening_paragraph;
        $this->closing_paragraph = (string) $offer->closing_paragraph;
        $this->show_total_row = (bool) $offer->show_total_row;
        $this->notes = (string) ($offer->notes ?? '');
        $this->populateSignerFromUser($user);
        $this->selected_unit_id = '';

        $this->items = $offer->items->map(fn ($item) => [
            'unit_id' => $item->unit_id,
            'description' => (string) $item->description,
            'specification' => (string) ($item->specification ?? ''),
            'price' => $this->formatAmount((float) $item->price),
            'unit_label' => (string) ($item->unit_label ?? '1 Unit'),
        ])->values()->toArray();

        if (empty($this->items)) {
            $this->items = [$this->blankItem()];
        }

        $this->showModal = true;
    }

    public function addItem(): void
    {
        $this->ensureFounder();
        $this->items[] = $this->blankItem();
    }

    public function addUnitAsItem(): void
    {
        $this->ensureFounder();

        if (empty($this->selected_unit_id)) {
            return;
        }

        $unit = Unit::with('project')->find((int) $this->selected_unit_id);
        if (!$unit) {
            return;
        }

        $projectName = $unit->project?->name;
        $categoryText = filled($unit->category) ? ucfirst((string) $unit->category) : 'Unit';
        $description = trim("{$categoryText} Blok/Kode {$unit->code}" . ($projectName ? " - {$projectName}" : ''));

        $specParts = [];
        if (filled($unit->type)) {
            $specParts[] = 'Tipe ' . $unit->type;
        }
        if ((float) $unit->land_area > 0) {
            $specParts[] = 'LT ' . $this->formatDecimal((float) $unit->land_area) . ' m²';
        }
        if ((float) $unit->building_area > 0) {
            $specParts[] = 'LB ' . $this->formatDecimal((float) $unit->building_area) . ' m²';
        }
        if ((float) $unit->land_width > 0 && (float) $unit->land_length > 0) {
            $specParts[] = 'Ukuran ' . $this->formatDecimal((float) $unit->land_width) . 'x' . $this->formatDecimal((float) $unit->land_length) . ' m';
        }

        $unitPrice = (float) ($unit->final_selling_price > 0
            ? $unit->final_selling_price
            : ($unit->hpp > 0 ? $unit->hpp : $unit->total_price));

        $newRow = [
            'unit_id' => $unit->id,
            'description' => $description,
            'specification' => implode(' | ', $specParts),
            'price' => $unitPrice > 0 ? $this->formatAmount($unitPrice) : '',
            'unit_label' => '1 Unit',
        ];

        if (
            count($this->items) === 1
            && trim((string) ($this->items[0]['description'] ?? '')) === ''
            && $this->parseAmount($this->items[0]['price'] ?? 0) <= 0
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

        if (count($this->items) <= 1) {
            $this->dispatch('notify', [
                'type' => 'warning',
                'title' => 'Minimal 1 Item',
                'message' => 'Surat penawaran harus memiliki minimal 1 baris rincian penawaran.',
            ]);

            return;
        }

        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    public function openPdfPreview(string $uuid): void
    {
        $this->ensureFounder();
        $offer = OfferLetter::where('uuid', $uuid)->firstOrFail();
        $url = route('offer-letters.pdf', $offer->uuid) . '?v=' . now()->timestamp;

        $this->openViewerModal('pdf', $url, 'Surat Penawaran - ' . $offer->letter_number);
    }

    public function save(): void
    {
        $user = $this->ensureFounder();

        $this->validate([
            'letter_number' => 'nullable|string|max:100',
            'document_title' => 'required|string|max:120',
            'category' => 'required|string|max:100',
            'letter_city' => 'required|string|max:80',
            'letter_date' => 'required|date',
            'attachment' => 'nullable|string|max:120',
            'subject' => 'required|string|max:255',
            'recipient_name' => 'required|string|max:180',
            'recipient_title' => 'nullable|string|max:180',
            'recipient_address' => 'nullable|string|max:1000',
            'opening_paragraph' => 'required|string|max:3000',
            'closing_paragraph' => 'required|string|max:3000',
            'show_total_row' => 'boolean',
            'notes' => 'nullable|string|max:2000',
            'items' => 'required|array|min:1',
            'items.*.description' => 'required|string|max:255',
            'items.*.specification' => 'nullable|string|max:500',
            'items.*.unit_label' => 'nullable|string|max:100',
        ], [
            'document_title.required' => 'Judul surat wajib diisi.',
            'category.required' => 'Kategori penawaran wajib diisi.',
            'category.max' => 'Kategori penawaran maksimal 100 karakter.',
            'letter_city.required' => 'Kota penerbitan surat wajib diisi.',
            'letter_date.required' => 'Tanggal surat wajib diisi.',
            'subject.required' => 'Perihal surat wajib diisi.',
            'recipient_name.required' => 'Nama penerima / tujuan penawaran wajib diisi.',
            'opening_paragraph.required' => 'Paragraf pembuka surat wajib diisi.',
            'closing_paragraph.required' => 'Paragraf penutup surat wajib diisi.',
            'items.required' => 'Minimal harus ada 1 item penawaran.',
            'items.*.description.required' => 'Uraian penawaran pada setiap baris wajib diisi.',
        ]);

        $preparedItems = [];
        $hasPriceError = false;
        foreach ($this->items as $idx => $item) {
            $parsedPrice = $this->parseAmount($item['price'] ?? 0);
            if ($parsedPrice <= 0) {
                $this->addError("items.{$idx}.price", 'Harga penawaran harus lebih dari Rp 0.');
                $hasPriceError = true;
            }

            $preparedItems[] = [
                'unit_id' => !empty($item['unit_id']) ? (int) $item['unit_id'] : null,
                'sort_order' => $idx + 1,
                'description' => trim((string) $item['description']),
                'specification' => filled($item['specification'] ?? null) ? trim((string) $item['specification']) : null,
                'price' => $parsedPrice,
                'unit_label' => filled($item['unit_label'] ?? null) ? trim((string) $item['unit_label']) : '1 Unit',
            ];
        }

        if ($hasPriceError) {
            return;
        }

        if (!$this->editingId || trim($this->signer_name) === '') {
            $this->populateSignerFromUser($user);
        }

        $totalAmount = array_sum(array_column($preparedItems, 'price'));
        $isUpdate = (bool) $this->editingId;

        $persistOffer = function () use ($user, $preparedItems, $totalAmount, $isUpdate) {
            return DB::transaction(function () use ($user, $preparedItems, $totalAmount, $isUpdate) {
            $payload = [
                'document_title' => trim($this->document_title),
                'category' => trim($this->category),
                'letter_city' => trim($this->letter_city),
                'letter_date' => $this->letter_date,
                'attachment' => trim($this->attachment) !== '' ? trim($this->attachment) : '-',
                'subject' => trim($this->subject),
                'recipient_name' => trim($this->recipient_name),
                'recipient_title' => filled($this->recipient_title) ? trim($this->recipient_title) : null,
                'recipient_address' => filled($this->recipient_address) ? trim($this->recipient_address) : null,
                'opening_paragraph' => trim($this->opening_paragraph),
                'closing_paragraph' => trim($this->closing_paragraph),
                'show_total_row' => $this->show_total_row,
                'total_amount' => $totalAmount,
                'signer_name' => $this->signer_name,
                'signer_position' => $this->signer_position,
                'signer_phone' => filled($this->signer_phone) ? $this->signer_phone : null,
                'notes' => filled($this->notes) ? trim($this->notes) : null,
            ];

            if ($isUpdate) {
                $offer = OfferLetter::findOrFail($this->editingId);
                $offer->update($payload);
                $offer->items()->delete();
            } else {
                $payload['letter_number'] = OfferLetter::generateDefaultLetterNumber($this->letter_date);
                $payload['created_by'] = $user->id;
                $offer = OfferLetter::create($payload);
            }

            $offer->items()->createMany($preparedItems);

            return $offer;
            });
        };

        $savedOffer = $isUpdate
            ? $persistOffer()
            : \App\Services\LetterNumberService::withLock($this->letter_date, $persistOffer);

        ActivityLogger::log(
            $isUpdate ? 'UPDATE_OFFER_LETTER' : 'CREATE_OFFER_LETTER',
            "Pengguna {$user->name} " . ($isUpdate ? 'memperbarui' : 'membuat') . " Surat Penawaran ({$savedOffer->letter_number}) kepada {$savedOffer->recipient_name} senilai Rp " . number_format($totalAmount, 0, ',', '.') . '.'
        );

        $this->showModal = false;
        $this->editingId = null;

        $this->dispatch('notify', [
            'type' => 'success',
            'title' => 'Berhasil!',
            'message' => $isUpdate
                ? "Surat Penawaran {$savedOffer->letter_number} berhasil diperbarui."
                : "Surat Penawaran {$savedOffer->letter_number} berhasil dibuat.",
        ]);
    }

    public function deleteOffer(int $id): void
    {
        $user = $this->ensureFounder();
        $offer = OfferLetter::findOrFail($id);

        $number = $offer->letter_number;
        $recipient = $offer->recipient_name;
        $offer->delete();

        ActivityLogger::log(
            'DELETE_OFFER_LETTER',
            "Pengguna {$user->name} menghapus Surat Penawaran ({$number}) kepada {$recipient}."
        );

        $this->dispatch('notify', [
            'type' => 'success',
            'title' => 'Dihapus',
            'message' => "Surat Penawaran {$number} berhasil dihapus.",
        ]);
    }

    private function blankItem(): array
    {
        return [
            'unit_id' => null,
            'description' => '',
            'specification' => '',
            'price' => '',
            'unit_label' => '1 Unit',
        ];
    }

    private function parseAmount(mixed $value): float
    {
        if (is_int($value) || is_float($value)) {
            return max(0.0, (float) $value);
        }

        $str = trim((string) $value);
        if ($str === '') {
            return 0.0;
        }

        if (preg_match('/^\d+\.\d{1,2}$/', $str)) {
            return max(0.0, (float) $str);
        }

        $digits = preg_replace('/[^0-9]/', '', $str);

        return $digits !== '' ? (float) $digits : 0.0;
    }

    private function formatAmount(float $value): string
    {
        return $value > 0 ? number_format(round($value), 0, ',', '.') : '';
    }

    private function formatDecimal(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ',');
    }

    public function render()
    {
        $this->ensureFounder();

        $query = OfferLetter::with(['items', 'creator']);

        $this->applyDatePeriodFilter($query, 'letter_date');

        if ($this->categoryFilter !== '') {
            $filterCandidates = [$this->categoryFilter];
            if (isset(OfferLetter::CATEGORIES[$this->categoryFilter])) {
                $filterCandidates[] = OfferLetter::CATEGORIES[$this->categoryFilter];
            }
            $presetKey = OfferLetter::resolvePresetKey($this->categoryFilter);
            if ($presetKey !== null) {
                $filterCandidates[] = $presetKey;
                $filterCandidates[] = OfferLetter::CATEGORIES[$presetKey];
            }
            $query->whereIn('category', array_values(array_unique($filterCandidates)));
        }

        if (trim($this->search) !== '') {
            $s = '%' . trim($this->search) . '%';
            $query->where(function ($q) use ($s) {
                $q->where('letter_number', 'like', $s)
                    ->orWhere('category', 'like', $s)
                    ->orWhere('recipient_name', 'like', $s)
                    ->orWhere('recipient_title', 'like', $s)
                    ->orWhere('subject', 'like', $s)
                    ->orWhereHas('items', function ($iq) use ($s) {
                        $iq->where('description', 'like', $s)
                            ->orWhere('specification', 'like', $s);
                    });
            });
        }

        $kpiRow = OfferLetter::query()
            ->selectRaw(
                'COUNT(*) as total_letters, SUM(CASE WHEN YEAR(letter_date) = ? AND MONTH(letter_date) = ? THEN 1 ELSE 0 END) as this_month_letters, COALESCE(SUM(total_amount), 0) as total_value',
                [now()->year, now()->month]
            )
            ->first();
        $totalLetters = (int) ($kpiRow->total_letters ?? 0);
        $thisMonthLetters = (int) ($kpiRow->this_month_letters ?? 0);
        $totalOfferValue = (float) ($kpiRow->total_value ?? 0);

        $offers = $query->orderByDesc('letter_date')
            ->orderByDesc('id')
            ->paginate(12);

        $savedCategoryLabels = OfferLetter::query()
            ->distinct()
            ->pluck('category')
            ->filter()
            ->mapWithKeys(function (string $raw) {
                $label = OfferLetter::CATEGORIES[$raw] ?? trim($raw);

                return [$label => $label];
            })
            ->toArray();

        $presetLabels = array_values(OfferLetter::CATEGORIES);
        $filterCategories = array_merge(
            array_combine($presetLabels, $presetLabels),
            $savedCategoryLabels
        );

        $selectableUnits = $this->showModal
            ? Unit::with('project')->orderBy('project_id')->orderBy('code')->get()
            : collect();

        $totalOfferAmount = 0.0;
        foreach ($this->items as $item) {
            $totalOfferAmount += $this->parseAmount($item['price'] ?? 0);
        }

        return view('livewire.offer-letters.index', [
            'offers' => $offers,
            'categories' => OfferLetter::CATEGORIES,
            'filterCategories' => $filterCategories,
            'totalLetters' => $totalLetters,
            'thisMonthLetters' => $thisMonthLetters,
            'totalOfferValue' => $totalOfferValue,
            'selectableUnits' => $selectableUnits,
            'totalOfferAmount' => $totalOfferAmount,
            'totalTerbilang' => $totalOfferAmount > 0 ? TerbilangHelper::rupiah($totalOfferAmount) : '',
        ])->layout('components.layouts.app', ['title' => 'Surat Penawaran']);
    }
}

