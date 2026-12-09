<?php

namespace App\Livewire\UnitRefunds;

use App\Enums\UnitStatus;
use App\Livewire\Traits\WithMediaViewer;
use App\Models\Booking;
use App\Models\CashflowTransaction;
use App\Models\Project;
use App\Models\Unit;
use App\Models\UnitInstallment;
use App\Models\UnitRefund;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\LetterNumberService;
use App\Traits\WithDatePeriodFilter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;
    use WithDatePeriodFilter;
    use WithMediaViewer;
    use WithFileUploads;

    public string $search = '';
    public string $projectFilter = '';

    protected $queryString = [
        'search' => ['except' => ''],
        'projectFilter' => ['except' => ''],
        'datePeriod' => ['except' => 'all'],
        'startDate' => ['except' => ''],
        'endDate' => ['except' => ''],
    ];

    // Modal Form State
    public bool $showModal = false;
    public ?int $editingId = null;

    // Modal Upload Surat Bertanda Tangan Pihak Kedua
    public bool $showSignedUploadModal = false;
    public ?int $signedUploadRefundId = null;
    public string $signedUploadRefundNumber = '';
    public string $signedUploadBuyerName = '';
    public ?string $signedUploadExistingName = null;
    public ?string $signedUploadExistingAt = null;
    public $signed_letter_file = null;

    public string $unit_id = '';
    public string $refund_number = '';
    public string $refund_date = '';
    public string $estimated_refund_date = '';
    public string $estimated_refund_note = '';
    public string $letter_city = 'Pekanbaru';

    // Data konsumen & pencairan
    public string $buyer_name = '';
    public string $buyer_nik = '';
    public string $buyer_phone = '';
    public string $buyer_address = '';

    // Nominal (string berformat titik ribuan di form)
    public string $total_paid_amount = '';
    public string $deduction_amount = '0';

    public string $refund_method = 'Transfer Bank';
    public string $bank_name = '';
    public string $account_number = '';
    public string $account_holder = '';
    public string $reason = '';
    public string $notes = '';
    public bool $record_cashflow = true;

    // Penandatangan (otomatis dari akun login)
    public string $signer_name = '';
    public string $signer_position = '';

    // Metadata tampilan pratinjau langsung
    public string $selected_project_name = '';
    public string $selected_unit_code = '';
    public string $selected_unit_category = '';
    public string $selected_unit_type = '';
    public string $selected_unit_land_area = '';
    public string $selected_unit_status_label = '';
    public string $selected_spp_number = '';
    public string $detected_payment_summary = '';

    private function ensureAuthorized(): User
    {
        $user = auth()->user();
        if (!$user || !$user->isAdminOrFounder()) {
            abort(403, 'Akses ditolak. Menu Refund Unit hanya dapat diakses oleh Founder, Admin, dan Supervisor.');
        }

        return $user;
    }

    public function mount(): void
    {
        $this->ensureAuthorized();
        $this->refund_date = date('Y-m-d');

        $prefillUnitId = request()->integer('refundUnit');
        if ($prefillUnitId > 0) {
            $targetUnit = Unit::find($prefillUnitId);
            if ($targetUnit && !in_array($targetUnit->status, [UnitStatus::TERSEDIA->value, 'infrastruktur'], true) && $targetUnit->category !== 'infrastruktur') {
                $this->openCreateModal();
                $this->unit_id = (string) $targetUnit->id;
                $this->updatedUnitId((string) $targetUnit->id);
            }
        }
    }

    public function selectRefundUnit(int $unitId): void
    {
        $this->ensureAuthorized();
        $this->unit_id = (string) $unitId;
        $this->updatedUnitId((string) $unitId);
    }

    public function clearSelectedUnit(): void
    {
        $this->ensureAuthorized();
        $this->unit_id = '';
        $this->buyer_name = '';
        $this->buyer_nik = '';
        $this->buyer_phone = '';
        $this->buyer_address = '';
        $this->account_holder = '';
        $this->total_paid_amount = '';
        $this->deduction_amount = '0';
        $this->resetSelectedUnitMeta();
    }

    public function updatingSearch(): void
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
        $this->projectFilter = '';
        $this->datePeriod = 'all';
        $this->startDate = '';
        $this->endDate = '';
        $this->resetPage();
    }

    public function updatedRefundDate(string $value): void
    {
        if (!$this->editingId && filled($value)) {
            try {
                $this->refund_number = LetterNumberService::generate(LetterNumberService::CODE_REFUND, $value);
            } catch (\Throwable) {
                // Abaikan format tanggal parsial saat pengguna sedang mengetik
            }
        }
    }

    public function updatedUnitId(string $value): void
    {
        $this->ensureAuthorized();

        if (trim($value) === '') {
            $this->resetSelectedUnitMeta();

            return;
        }

        $unit = Unit::with(['project', 'bookings', 'officialDocument', 'installment.payments'])
            ->find((int) $value);

        if (!$unit) {
            $this->resetSelectedUnitMeta();

            return;
        }

        $officialDoc = $unit->officialDocument;
        $activeBookings = $unit->bookings
            ->whereIn('status', ['active', 'converted'])
            ->sortByDesc('id')
            ->values();
        $latestBooking = $activeBookings->first() ?? $unit->bookings->sortByDesc('id')->first();
        $installment = $unit->installment;

        // Isi metadata pratinjau
        $this->selected_project_name = (string) ($unit->project?->name ?? '-');
        $this->selected_unit_code = (string) $unit->code;
        $this->selected_unit_category = ucfirst((string) ($unit->category ?: 'Kavling'));
        $this->selected_unit_type = (string) ($unit->type ?? '');
        $this->selected_unit_land_area = (float) $unit->land_area > 0
            ? rtrim(rtrim(number_format((float) $unit->land_area, 2, ',', '.'), '0'), ',') . ' m²'
            : '-';
        $this->selected_unit_status_label = UnitStatus::label($unit->status);
        $this->selected_spp_number = (string) ($officialDoc?->document_number ?? '');

        // Auto-isi data konsumen
        $this->buyer_name = (string) ($officialDoc?->buyer_name ?: ($latestBooking?->buyer_name ?: ''));
        $this->buyer_nik = (string) ($officialDoc?->buyer_nik ?: '');
        $this->buyer_phone = (string) ($officialDoc?->buyer_contact ?: ($latestBooking?->buyer_phone ?: ''));
        $this->buyer_address = (string) ($officialDoc?->buyer_address && $officialDoc->buyer_address !== '-' ? $officialDoc->buyer_address : '');
        $this->account_holder = $this->buyer_name;

        // Auto-hitung total dana masuk dari catatan pembayaran unit
        $bookingFeeSum = (float) $activeBookings->sum('booking_amount');
        $bookingDpSum = (float) $activeBookings->sum('dp_amount');

        if ($installment) {
            $instPaid = (float) $installment->total_paid;
            $detected = $instPaid;
            if ($bookingFeeSum > 0 && $instPaid < (float) $installment->total_price) {
                $detected += $bookingFeeSum;
            }

            $parts = ['Skema Cicilan/DP: Rp ' . number_format($instPaid, 0, ',', '.')];
            if ($bookingFeeSum > 0 && $detected > $instPaid) {
                $parts[] = 'Booking Fee: Rp ' . number_format($bookingFeeSum, 0, ',', '.');
            }
            $this->detected_payment_summary = 'Terdeteksi otomatis (' . implode(' + ', $parts) . ')';
        } elseif ($activeBookings->isNotEmpty()) {
            $detected = $bookingFeeSum + $bookingDpSum;
            if ($detected <= 0 && in_array($unit->status, ['terjual', 'converted'], true) && (float) $unit->final_selling_price > 0) {
                $detected = (float) $unit->final_selling_price;
                $this->detected_payment_summary = 'Terdeteksi dari Harga Jual Final Unit: Rp ' . number_format($detected, 0, ',', '.');
            } else {
                $this->detected_payment_summary = 'Terdeteksi otomatis (Booking Fee: Rp ' . number_format($bookingFeeSum, 0, ',', '.') . ' + DP: Rp ' . number_format($bookingDpSum, 0, ',', '.') . ')';
            }
        } else {
            $detected = (float) ($unit->final_selling_price > 0 ? $unit->final_selling_price : 0);
            $this->detected_payment_summary = $detected > 0
                ? 'Terdeteksi dari Harga Jual Final Unit: Rp ' . number_format($detected, 0, ',', '.')
                : 'Belum ada riwayat pembayaran otomatis, silakan isi nominal manual.';
        }

        $this->total_paid_amount = $detected > 0 ? $this->formatAmount($detected) : '';
        $this->deduction_amount = '0';
    }

    private function populateSignerFromUser(User $user): void
    {
        $this->signer_name = $user->name;
        $this->signer_position = filled($user->position)
            ? (string) $user->position
            : match ($user->role) {
                'founder' => 'Direktur Utama ' . UnitRefund::DEFAULT_COMPANY_NAME,
                'supervisor' => 'Supervisor ' . UnitRefund::DEFAULT_COMPANY_NAME,
                default => 'Admin ' . UnitRefund::DEFAULT_COMPANY_NAME,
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
        $this->unit_id = '';
        $this->refund_date = date('Y-m-d');
        $this->estimated_refund_date = '';
        $this->estimated_refund_note = '';
        $this->letter_city = 'Pekanbaru';
        $this->refund_number = LetterNumberService::generate(LetterNumberService::CODE_REFUND, $this->refund_date);
        $this->buyer_name = '';
        $this->buyer_nik = '';
        $this->buyer_phone = '';
        $this->buyer_address = '';
        $this->total_paid_amount = '';
        $this->deduction_amount = '0';
        $this->refund_method = 'Transfer Bank';
        $this->bank_name = '';
        $this->account_number = '';
        $this->account_holder = '';
        $this->reason = '';
        $this->notes = UnitRefund::defaultNotes();
        $this->record_cashflow = true;
        $this->populateSignerFromUser($user);
        $this->resetSelectedUnitMeta();

        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
    }

    public function editRefund(int $id): void
    {
        $this->ensureAuthorized();
        $refund = UnitRefund::with(['project', 'unit', 'officialDocument'])->findOrFail($id);
        $this->resetValidation();

        $this->editingId = $refund->id;
        $this->unit_id = (string) $refund->unit_id;
        $this->refund_number = (string) $refund->refund_number;
        $this->refund_date = $refund->refund_date ? $refund->refund_date->format('Y-m-d') : date('Y-m-d');
        $this->estimated_refund_date = $refund->estimated_refund_date ? $refund->estimated_refund_date->format('Y-m-d') : '';
        $this->estimated_refund_note = (string) ($refund->estimated_refund_note ?? '');
        $this->letter_city = (string) ($refund->letter_city ?: 'Pekanbaru');
        $this->buyer_name = (string) $refund->buyer_name;
        $this->buyer_nik = (string) ($refund->buyer_nik ?? '');
        $this->buyer_phone = (string) ($refund->buyer_phone ?? '');
        $this->buyer_address = (string) ($refund->buyer_address ?? '');
        $this->total_paid_amount = $this->formatAmount((float) $refund->total_paid_amount);
        $this->deduction_amount = (float) $refund->deduction_amount > 0
            ? $this->formatAmount((float) $refund->deduction_amount)
            : '0';
        $this->refund_method = (string) ($refund->refund_method ?: 'Transfer Bank');
        $this->bank_name = (string) ($refund->bank_name ?? '');
        $this->account_number = (string) ($refund->account_number ?? '');
        $this->account_holder = (string) ($refund->account_holder ?? '');
        $this->reason = (string) $refund->reason;
        $this->notes = (string) ($refund->notes ?: UnitRefund::defaultNotes());
        $this->record_cashflow = (bool) $refund->record_cashflow;
        $this->signer_name = (string) $refund->signer_name;
        $this->signer_position = (string) $refund->signer_position;

        $this->selected_project_name = (string) ($refund->project?->name ?? '-');
        $this->selected_unit_code = (string) ($refund->unit?->code ?? '-');
        $this->selected_unit_category = ucfirst((string) ($refund->unit?->category ?: 'Kavling'));
        $this->selected_unit_type = (string) ($refund->unit?->type ?? '');
        $this->selected_unit_land_area = $refund->unit && (float) $refund->unit->land_area > 0
            ? rtrim(rtrim(number_format((float) $refund->unit->land_area, 2, ',', '.'), '0'), ',') . ' m²'
            : '-';
        $this->selected_unit_status_label = $refund->previous_status_label;
        $this->selected_spp_number = (string) ($refund->officialDocument?->document_number ?? '');
        $this->detected_payment_summary = 'Mode edit data surat refund yang sudah diterbitkan.';

        $this->showModal = true;
    }

    public function openPdfPreview(string $uuid): void
    {
        $this->ensureAuthorized();
        $refund = UnitRefund::where('uuid', $uuid)->firstOrFail();
        $url = route('unit-refunds.pdf', $refund->uuid) . '?v=' . now()->timestamp;

        $this->openViewerModal('pdf', $url, 'Surat Refund Unit - ' . $refund->refund_number);
    }

    public function openSignedUploadModal(int $id): void
    {
        $this->ensureAuthorized();
        $refund = UnitRefund::findOrFail($id);
        $this->resetValidation();

        $this->signedUploadRefundId = $refund->id;
        $this->signedUploadRefundNumber = (string) $refund->refund_number;
        $this->signedUploadBuyerName = (string) $refund->buyer_name;
        $this->signedUploadExistingName = $refund->signed_letter_original_name;
        $this->signedUploadExistingAt = $refund->signed_letter_uploaded_at
            ? $refund->signed_letter_uploaded_at->timezone('Asia/Jakarta')->format('d/m/Y H:i')
            : null;
        $this->signed_letter_file = null;
        $this->showSignedUploadModal = true;
    }

    public function closeSignedUploadModal(): void
    {
        $this->showSignedUploadModal = false;
        $this->signedUploadRefundId = null;
        $this->signedUploadRefundNumber = '';
        $this->signedUploadBuyerName = '';
        $this->signedUploadExistingName = null;
        $this->signedUploadExistingAt = null;
        $this->signed_letter_file = null;
        $this->resetValidation(['signed_letter_file']);
    }

    public function saveSignedLetter(): void
    {
        $user = $this->ensureAuthorized();

        if (!$this->signedUploadRefundId) {
            return;
        }

        $this->validate([
            'signed_letter_file' => 'required|file|mimes:pdf,jpg,jpeg,png,webp|max:10240',
        ], [
            'signed_letter_file.required' => 'Silakan pilih berkas surat refund yang telah ditandatangani Pihak Kedua.',
            'signed_letter_file.mimes' => 'Format berkas harus berupa PDF, JPG, JPEG, PNG, atau WEBP.',
            'signed_letter_file.max' => 'Ukuran berkas maksimal 10 MB.',
        ]);

        $refund = UnitRefund::findOrFail($this->signedUploadRefundId);
        $oldPath = $refund->signed_letter_path;

        $ext = strtolower($this->signed_letter_file->getClientOriginalExtension() ?: 'pdf');
        $fileName = (string) Str::uuid() . '.' . $ext;
        $storedPath = $this->signed_letter_file->storeAs('unit-refunds/signed-letters', $fileName, 'local');
        $originalName = Str::limit((string) $this->signed_letter_file->getClientOriginalName(), 240, '');

        $refund->update([
            'signed_letter_path' => $storedPath,
            'signed_letter_original_name' => $originalName,
            'signed_letter_uploaded_at' => now(),
            'signed_letter_uploaded_by' => $user->id,
        ]);

        if (filled($oldPath) && $oldPath !== $storedPath && Storage::disk('local')->exists($oldPath)) {
            Storage::disk('local')->delete($oldPath);
        }

        ActivityLogger::log(
            'UNIT_REFUND_SIGNED_LETTER_UPLOADED',
            "Pengguna {$user->name} mengunggah berkas Surat Refund bertanda tangan Pihak Kedua ({$refund->refund_number}) atas nama {$refund->buyer_name} [{$originalName}]."
        );

        $this->closeSignedUploadModal();

        $this->dispatch('notify', [
            'type' => 'success',
            'title' => 'Berkas Terunggah!',
            'message' => "Surat Refund bertanda tangan Pihak Kedua untuk {$refund->refund_number} berhasil disimpan.",
        ]);
    }

    public function removeSignedLetter(int $id): void
    {
        $user = $this->ensureAuthorized();
        $refund = UnitRefund::findOrFail($id);

        if (!filled($refund->signed_letter_path)) {
            return;
        }

        $oldPath = $refund->signed_letter_path;
        $number = $refund->refund_number;

        $refund->update([
            'signed_letter_path' => null,
            'signed_letter_original_name' => null,
            'signed_letter_uploaded_at' => null,
            'signed_letter_uploaded_by' => null,
        ]);

        if (Storage::disk('local')->exists($oldPath)) {
            Storage::disk('local')->delete($oldPath);
        }

        if ($this->signedUploadRefundId === $refund->id) {
            $this->signedUploadExistingName = null;
            $this->signedUploadExistingAt = null;
        }

        ActivityLogger::log(
            'UNIT_REFUND_SIGNED_LETTER_DELETED',
            "Pengguna {$user->name} menghapus berkas Surat Refund bertanda tangan Pihak Kedua ({$number})."
        );

        $this->dispatch('notify', [
            'type' => 'success',
            'title' => 'Berkas Dihapus',
            'message' => "Berkas surat bertanda tangan untuk {$number} telah dihapus.",
        ]);
    }

    public function openSignedLetterPreview(string $uuid): void
    {
        $this->ensureAuthorized();
        $refund = UnitRefund::where('uuid', $uuid)->firstOrFail();

        if (!$refund->has_signed_letter) {
            $this->dispatch('notify', [
                'type' => 'error',
                'title' => 'Belum Ada Berkas',
                'message' => 'Surat refund yang telah ditandatangani Pihak Kedua belum diunggah untuk transaksi ini.',
            ]);

            return;
        }

        $url = route('unit-refunds.signed-letter', $refund->uuid) . '?v=' . now()->timestamp;

        $this->openViewerModal(
            $refund->signed_letter_viewer_type,
            $url,
            'Surat Refund TTD Pihak Kedua - ' . $refund->refund_number
        );
    }

    public function save(): void
    {
        $user = $this->ensureAuthorized();

        $rules = [
            'refund_date' => 'required|date',
            'estimated_refund_date' => 'nullable|date',
            'estimated_refund_note' => 'nullable|string|max:255',
            'letter_city' => 'required|string|max:80',
            'buyer_name' => 'required|string|max:180',
            'buyer_nik' => 'nullable|string|max:40',
            'buyer_phone' => 'nullable|string|max:40',
            'buyer_address' => 'nullable|string|max:1000',
            'refund_method' => 'required|in:' . implode(',', array_keys(UnitRefund::REFUND_METHODS)),
            'bank_name' => 'nullable|string|max:100',
            'account_number' => 'nullable|string|max:80',
            'account_holder' => 'nullable|string|max:180',
            'reason' => 'required|string|max:2000',
            'notes' => 'nullable|string|max:2500',
            'record_cashflow' => 'boolean',
        ];

        if (!$this->editingId) {
            $rules['unit_id'] = 'required|exists:units,id';
        }

        $this->validate($rules, [
            'unit_id.required' => 'Silakan pilih unit properti yang akan direfund.',
            'refund_date.required' => 'Tanggal surat refund wajib diisi.',
            'letter_city.required' => 'Kota penerbitan surat wajib diisi.',
            'buyer_name.required' => 'Nama konsumen penerima refund wajib diisi.',
            'reason.required' => 'Alasan pembatalan / refund wajib diisi.',
        ]);

        $totalPaid = $this->parseAmount($this->total_paid_amount);
        $deduction = $this->parseAmount($this->deduction_amount);

        if ($totalPaid < 0) {
            $this->addError('total_paid_amount', 'Total pembayaran masuk tidak valid.');

            return;
        }
        if ($deduction > $totalPaid) {
            $this->addError('deduction_amount', 'Potongan administrasi tidak boleh melebihi total pembayaran masuk.');

            return;
        }

        $refundAmount = max(0.0, $totalPaid - $deduction);

        if (!$this->editingId || trim($this->signer_name) === '') {
            $this->populateSignerFromUser($user);
        }

        $isUpdate = (bool) $this->editingId;

        if (!$isUpdate) {
            $checkUnit = Unit::find((int) $this->unit_id);
            if (!$checkUnit || in_array($checkUnit->status, [UnitStatus::TERSEDIA->value, UnitStatus::DITOLAK->value, UnitStatus::DRAFT->value, UnitStatus::BATAL->value], true)) {
                $this->addError('unit_id', 'Unit ini berstatus Tersedia / Draft / Batal / Proposal Ditolak dan tidak dapat diproses refund.');

                return;
            }
        }

        $persistRefund = function () use ($user, $totalPaid, $deduction, $refundAmount, $isUpdate) {
            return DB::transaction(function () use ($user, $totalPaid, $deduction, $refundAmount, $isUpdate) {
            if ($isUpdate) {
                $refund = UnitRefund::with(['project', 'unit'])->findOrFail($this->editingId);
                $refund->update([
                    'refund_date' => $this->refund_date,
                    'estimated_refund_date' => filled($this->estimated_refund_date) ? $this->estimated_refund_date : null,
                    'estimated_refund_note' => filled($this->estimated_refund_note) ? trim($this->estimated_refund_note) : null,
                    'letter_city' => trim($this->letter_city),
                    'buyer_name' => trim($this->buyer_name),
                    'buyer_nik' => filled($this->buyer_nik) ? trim($this->buyer_nik) : null,
                    'buyer_phone' => filled($this->buyer_phone) ? trim($this->buyer_phone) : null,
                    'buyer_address' => filled($this->buyer_address) ? trim($this->buyer_address) : null,
                    'total_paid_amount' => $totalPaid,
                    'deduction_amount' => $deduction,
                    'refund_amount' => $refundAmount,
                    'refund_method' => $this->refund_method,
                    'bank_name' => $this->refund_method === 'Transfer Bank' && filled($this->bank_name) ? trim($this->bank_name) : null,
                    'account_number' => $this->refund_method === 'Transfer Bank' && filled($this->account_number) ? trim($this->account_number) : null,
                    'account_holder' => $this->refund_method === 'Transfer Bank' && filled($this->account_holder) ? trim($this->account_holder) : null,
                    'reason' => trim($this->reason),
                    'notes' => filled($this->notes) ? trim($this->notes) : UnitRefund::defaultNotes(),
                    'record_cashflow' => $this->record_cashflow,
                    'signer_name' => $this->signer_name,
                    'signer_position' => $this->signer_position,
                ]);

                $existingCashflow = CashflowTransaction::where('reference_type', UnitRefund::class)
                    ->where('reference_id', $refund->id)
                    ->first();

                if ($this->record_cashflow && $refundAmount > 0) {
                    $cfPayload = [
                        'project_id' => $refund->project_id,
                        'type' => 'keluar',
                        'category' => 'lainnya',
                        'amount' => $refundAmount,
                        'transaction_date' => $this->refund_date,
                        'description' => "Refund Unit {$refund->unit?->code} ({$refund->project?->name}) - {$refund->buyer_name} [{$refund->refund_number}]",
                        'reference_type' => UnitRefund::class,
                        'reference_id' => $refund->id,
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

                return $refund;
            }

            $unit = Unit::with(['project', 'bookings', 'officialDocument', 'installment'])
                ->lockForUpdate()
                ->findOrFail((int) $this->unit_id);

            $previousStatus = (string) $unit->status;
            $activeBookings = $unit->bookings->whereIn('status', ['active', 'converted']);
            $latestBooking = $activeBookings->sortByDesc('id')->first();
            $officialDoc = $unit->officialDocument;
            $activeInstallment = $unit->installment;

            $refundNumber = LetterNumberService::generate(LetterNumberService::CODE_REFUND, $this->refund_date);

            $refund = UnitRefund::create([
                'refund_number' => $refundNumber,
                'project_id' => $unit->project_id,
                'unit_id' => $unit->id,
                'booking_id' => $latestBooking?->id,
                'official_document_id' => $officialDoc?->id,
                'unit_installment_id' => $activeInstallment?->id,
                'previous_unit_status' => $previousStatus,
                'buyer_name' => trim($this->buyer_name),
                'buyer_nik' => filled($this->buyer_nik) ? trim($this->buyer_nik) : null,
                'buyer_phone' => filled($this->buyer_phone) ? trim($this->buyer_phone) : null,
                'buyer_address' => filled($this->buyer_address) ? trim($this->buyer_address) : null,
                'total_paid_amount' => $totalPaid,
                'deduction_amount' => $deduction,
                'refund_amount' => $refundAmount,
                'refund_date' => $this->refund_date,
                'estimated_refund_date' => filled($this->estimated_refund_date) ? $this->estimated_refund_date : null,
                'estimated_refund_note' => filled($this->estimated_refund_note) ? trim($this->estimated_refund_note) : null,
                'letter_city' => trim($this->letter_city),
                'refund_method' => $this->refund_method,
                'bank_name' => $this->refund_method === 'Transfer Bank' && filled($this->bank_name) ? trim($this->bank_name) : null,
                'account_number' => $this->refund_method === 'Transfer Bank' && filled($this->account_number) ? trim($this->account_number) : null,
                'account_holder' => $this->refund_method === 'Transfer Bank' && filled($this->account_holder) ? trim($this->account_holder) : null,
                'reason' => trim($this->reason),
                'notes' => filled($this->notes) ? trim($this->notes) : UnitRefund::defaultNotes(),
                'record_cashflow' => $this->record_cashflow,
                'signer_name' => $this->signer_name,
                'signer_position' => $this->signer_position,
                'created_by' => $user->id,
            ]);

            // 1. Tandai seluruh booking aktif / converted pada unit sebagai refunded
            foreach ($activeBookings as $booking) {
                $booking->update([
                    'status' => 'refunded',
                    'notes' => trim(($booking->notes ? $booking->notes . ' | ' : '') . "Refund Unit ({$refund->refund_number}) oleh {$user->name} pada " . now()->format('d/m/Y H:i')),
                ]);
            }

            // 2. Tandai seluruh skema cicilan aktif pada unit sebagai dibatalkan
            UnitInstallment::where('unit_id', $unit->id)
                ->where('status', '!=', 'dibatalkan')
                ->update(['status' => 'dibatalkan']);

            // 2b. Batalkan proposal harga aktif/disetujui pada unit agar tidak terbawa ke penjualan berikutnya
            \App\Models\PriceProposal::where('unit_id', $unit->id)
                ->whereIn('status', ['menunggu', 'disetujui'])
                ->get()
                ->each(function ($proposal) use ($refund, $user) {
                    $proposal->update([
                        'status' => 'ditolak',
                        'notes' => trim(($proposal->notes ? $proposal->notes . ' | ' : '') . "Dibatalkan otomatis karena Refund Unit ({$refund->refund_number}) oleh {$user->name}"),
                    ]);
                });

            // 3. Kembalikan status unit menjadi Tersedia
            $unit->update(['status' => UnitStatus::TERSEDIA->value]);

            // 4. Catat Kas Keluar di Arus Kas jika diaktifkan dan nominal refund > 0
            if ($this->record_cashflow && $refundAmount > 0) {
                CashflowTransaction::create([
                    'project_id' => $unit->project_id,
                    'type' => 'keluar',
                    'category' => 'lainnya',
                    'amount' => $refundAmount,
                    'transaction_date' => $this->refund_date,
                    'description' => "Refund Unit {$unit->code} ({$unit->project?->name}) - {$refund->buyer_name} [{$refund->refund_number}]",
                    'reference_type' => UnitRefund::class,
                    'reference_id' => $refund->id,
                    'created_by' => $user->id,
                ]);
            }

            return $refund;
            });
        };

        $savedRefund = $isUpdate
            ? $persistRefund()
            : LetterNumberService::withLock($this->refund_date, $persistRefund);

        ActivityLogger::log(
            $isUpdate ? 'UNIT_REFUND_UPDATED' : 'UNIT_REFUND_CREATED',
            "Pengguna {$user->name} ({$user->role}) " . ($isUpdate ? 'memperbarui' : 'memproses') . " Refund Unit ({$savedRefund->refund_number}) untuk Unit {$savedRefund->unit?->code} atas nama {$savedRefund->buyer_name} sebesar Rp " . number_format($refundAmount, 0, ',', '.') . '.'
        );

        $this->showModal = false;
        $this->editingId = null;

        $this->dispatch('notify', [
            'type' => 'success',
            'title' => $isUpdate ? 'Diperbarui!' : 'Refund Diproses!',
            'message' => $isUpdate
                ? "Data Surat Refund {$savedRefund->refund_number} berhasil diperbarui."
                : "Unit berhasil direfund ({$savedRefund->refund_number}), status unit kembali Tersedia, dan Surat Refund PDF siap dicetak.",
        ]);

        if (!$isUpdate) {
            $this->openPdfPreview($savedRefund->uuid);
        }
    }

    public function deleteRefund(int $id): void
    {
        $user = $this->ensureAuthorized();
        if (!$user->isSuperAdmin()) {
            $this->dispatch('notify', [
                'type' => 'error',
                'title' => 'Akses Ditolak',
                'message' => 'Hanya Founder / Supervisor yang berhak menghapus arsip Refund Unit.',
            ]);

            return;
        }

        $refund = UnitRefund::with('unit')->findOrFail($id);
        $number = $refund->refund_number;
        $buyer = $refund->buyer_name;
        $signedPath = $refund->signed_letter_path;

        DB::transaction(function () use ($refund) {
            CashflowTransaction::where('reference_type', UnitRefund::class)
                ->where('reference_id', $refund->id)
                ->delete();

            $refund->delete();
        });

        if (filled($signedPath) && Storage::disk('local')->exists($signedPath)) {
            Storage::disk('local')->delete($signedPath);
        }

        ActivityLogger::log(
            'UNIT_REFUND_DELETED',
            "Pengguna {$user->name} menghapus arsip Surat Refund ({$number}) atas nama {$buyer} beserta mutasi kas keluar terkait."
        );

        $this->dispatch('notify', [
            'type' => 'success',
            'title' => 'Dihapus',
            'message' => "Arsip Surat Refund {$number} berhasil dihapus.",
        ]);
    }

    private function resetSelectedUnitMeta(): void
    {
        $this->selected_project_name = '';
        $this->selected_unit_code = '';
        $this->selected_unit_category = '';
        $this->selected_unit_type = '';
        $this->selected_unit_land_area = '';
        $this->selected_unit_status_label = '';
        $this->selected_spp_number = '';
        $this->detected_payment_summary = '';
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

    public function render()
    {
        $this->ensureAuthorized();

        $query = UnitRefund::with(['project', 'unit', 'officialDocument', 'creator', 'signedLetterUploader:id,name']);

        $this->applyDatePeriodFilter($query, 'refund_date');

        if ($this->projectFilter !== '') {
            $query->where('project_id', (int) $this->projectFilter);
        }

        if (trim($this->search) !== '') {
            $s = '%' . trim($this->search) . '%';
            $query->where(function ($q) use ($s) {
                $q->where('refund_number', 'like', $s)
                    ->orWhere('buyer_name', 'like', $s)
                    ->orWhere('buyer_phone', 'like', $s)
                    ->orWhere('reason', 'like', $s)
                    ->orWhereHas('unit', fn ($uq) => $uq->where('code', 'like', $s))
                    ->orWhereHas('project', fn ($pq) => $pq->where('name', 'like', $s));
            });
        }

        $kpiRow = UnitRefund::query()
            ->selectRaw('COUNT(*) as total_count, COALESCE(SUM(refund_amount), 0) as total_refund, COALESCE(SUM(deduction_amount), 0) as total_deduction')
            ->first();
        $totalRefundsCount = (int) ($kpiRow->total_count ?? 0);
        $totalRefundAmount = (float) ($kpiRow->total_refund ?? 0);
        $totalDeductionAmount = (float) ($kpiRow->total_deduction ?? 0);

        $refunds = $query->orderByDesc('refund_date')
            ->orderByDesc('id')
            ->paginate(12);

        $projects = Project::orderBy('name')->get(['id', 'name']);

        $refundableUnits = ($this->showModal && !$this->editingId)
            ? Unit::with(['project:id,name', 'officialDocument', 'activeBooking', 'bookings'])
                ->whereNotIn('status', [UnitStatus::TERSEDIA->value, UnitStatus::DITOLAK->value, UnitStatus::DRAFT->value, UnitStatus::BATAL->value, 'infrastruktur'])
                ->where('category', '!=', 'infrastruktur')
                ->orderBy('project_id')
                ->orderBy('code')
                ->get()
            : collect();

        $refundableUnitOptions = $refundableUnits->map(function (Unit $uItem) {
            $projectName = (string) ($uItem->project?->name ?? 'Proyek');
            $buyerName = (string) $uItem->buyer_name;
            $statusLabel = (string) $uItem->status_label;

            return [
                'id' => $uItem->id,
                'code' => (string) $uItem->code,
                'project_name' => $projectName,
                'status_label' => $statusLabel,
                'buyer_name' => $buyerName,
                'search_text' => strtolower(trim("{$uItem->code} {$projectName} {$buyerName} {$statusLabel}")),
            ];
        })->values()->all();

        return view('livewire.unit-refunds.index', [
            'refunds' => $refunds,
            'projects' => $projects,
            'refundableUnits' => $refundableUnits,
            'refundableUnitOptions' => $refundableUnitOptions,
            'refundMethods' => UnitRefund::REFUND_METHODS,
            'totalRefundsCount' => $totalRefundsCount,
            'totalRefundAmount' => $totalRefundAmount,
            'totalDeductionAmount' => $totalDeductionAmount,
        ])->layout('components.layouts.app', ['title' => 'Refund Unit']);
    }
}

