<?php

namespace App\Livewire\Bookings;

use App\Models\Booking;
use App\Models\CashflowTransaction;
use App\Models\Project;
use App\Models\Unit;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Livewire\Traits\WithFileUploadValidation;
use App\Traits\WithDatePeriodFilter;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;
    use WithFileUploads;
    use WithFileUploadValidation;
    use WithDatePeriodFilter;

    public ?int $projectFilter = null;
    public string $typeFilter = '';
    public string $statusFilter = '';
    public string $search = '';
    public ?int $editingBookingId = null;

    protected $queryString = [
        'projectFilter' => ['except' => null],
        'typeFilter' => ['except' => ''],
        'statusFilter' => ['except' => ''],
        'search' => ['except' => ''],
        'datePeriod' => ['except' => 'all'],
        'startDate' => ['except' => ''],
        'endDate' => ['except' => ''],
    ];

    public function mount(): void
    {
        $user = auth()->user();
        if ($user?->isAdmin() || $user?->isMarketing()) {
            abort(403, 'Akses modul Booking Fee & DP tidak diizinkan untuk role Anda.');
        }
    }

    // Viewer Modal (PDF Viewer)
    public bool $showViewerModal = false;
    public string $viewerType = 'pdf';
    public string $viewerUrl = '';
    public string $viewerTitle = '';

    // Image Modal (Foto Resi Pembayaran Modal)
    public bool $showImageModal = false;
    public string $imageModalUrl = '';
    public string $imageModalTitle = '';

    public function openViewerModal(string $type, string $url, string $title = ''): void
    {
        $this->viewerType = $type;
        $this->viewerUrl = $url;
        $this->viewerTitle = $title ?: ($type === 'image' ? 'Foto Resi Bukti Transfer / DP' : 'Pratinjau Resi PDF');
        $this->showViewerModal = true;
        if ($type === 'image') {
            $this->showImageModal = true;
            $this->imageModalUrl = $url;
            $this->imageModalTitle = $this->viewerTitle;
        }
    }

    public function closeViewerModal(): void
    {
        $this->showViewerModal = false;
        $this->viewerType = '';
        $this->viewerUrl = '';
        $this->viewerTitle = '';
        $this->showImageModal = false;
        $this->imageModalUrl = '';
        $this->imageModalTitle = '';
    }

    public function openImageModal(string $url, string $title = ''): void
    {
        $this->openViewerModal('image', $url, $title ?: 'Foto Resi Bukti Transfer / DP');
    }

    public function closeImageModal(): void
    {
        $this->closeViewerModal();
    }

    // Modal state
    public bool $showModal = false;
    public ?int $project_id = null;
    public ?int $unit_id = null;
    public string $buyer_name = '';
    public string $buyer_phone = '';
    public string $booking_type = 'unit';
    public float $booking_amount = 0;
    public float $dp_amount = 0;
    public ?string $booking_date = null;
    public ?string $expiry_date = null;
    public string $notes = '';
    public $receipt_photo = null;

    protected function rules(): array
    {
        return [
            'project_id' => 'required|exists:projects,id',
            'unit_id' => 'nullable|exists:units,id',
            'buyer_name' => 'required|string|max:255',
            'buyer_phone' => 'required|string|max:50',
            'booking_type' => 'required|in:project,unit',
            'booking_amount' => 'required|numeric|min:1000',
            'dp_amount' => 'nullable|numeric|min:0',
            'booking_date' => 'required|date',
            'expiry_date' => 'nullable|date|after_or_equal:booking_date',
            'notes' => 'nullable|string|max:500',
            'receipt_photo' => 'nullable|file|mimes:jpg,jpeg,png,webp,heic,heif|max:10240',
        ];
    }

    public function updatedReceiptPhoto(): void
    {
        $this->validate([
            'receipt_photo' => 'nullable|file|mimes:jpg,jpeg,png,webp,heic,heif,pdf|max:10240',
        ]);
    }

    public function create(): void
    {
        $this->resetValidation();
        $this->editingBookingId = null;
        $this->reset(['project_id', 'unit_id', 'buyer_name', 'buyer_phone', 'booking_amount', 'dp_amount', 'notes', 'receipt_photo']);
        $this->booking_amount = 5000000;
        $this->dp_amount = 0;
        $this->booking_type = 'unit';
        $this->booking_date = now()->toDateString();
        $this->expiry_date = now()->addDays(14)->toDateString();
        $this->showModal = true;
    }

    public function editBooking($id): void
    {
        $user = Auth::user();
        if (!$user->isAdminOrFounder() && !$user->isFinance()) {
            session()->flash('error', 'Hanya Admin Utama dan Finance yang berhak mengubah data booking.');
            return;
        }

        $booking = Booking::findOrFail((int) $id);
        $this->resetValidation();
        $this->editingBookingId = $booking->id;
        $this->project_id = $booking->project_id;
        $this->booking_type = $booking->booking_type;
        $this->unit_id = $booking->unit_id;
        $this->buyer_name = $booking->buyer_name;
        $this->buyer_phone = $booking->buyer_phone;
        $this->booking_amount = (float) $booking->booking_amount;
        $this->dp_amount = (float) $booking->dp_amount;
        $this->booking_date = $booking->booking_date ? $booking->booking_date->format('Y-m-d') : null;
        $this->expiry_date = $booking->expiry_date ? $booking->expiry_date->format('Y-m-d') : null;
        $this->notes = $booking->notes ?? '';
        $this->receipt_photo = null;
        $this->showModal = true;
    }

    public function openEditModal($id): void
    {
        $this->editBooking($id);
    }

    public function save(): void
    {
        $user = Auth::user();

        if ($this->unit_id === '') {
            $this->unit_id = null;
        }

        if ($this->editingBookingId) {
            if (!$user->isAdminOrFounder() && !$user->isFinance()) {
                session()->flash('error', 'Hanya Admin Utama dan Finance yang berhak mengedit data booking.');
                return;
            }

            $validated = $this->validate();
            $validated['dp_amount'] = (float)($this->dp_amount ?: 0);

            if ($this->receipt_photo) {
                $validated['receipt_photo_path'] = \App\Services\ImageCompressor::compressAndStore($this->receipt_photo, 'receipts/bookings');
            }
            unset($validated['receipt_photo']);

            $booking = DB::transaction(function () use ($validated) {
                $booking = Booking::lockForUpdate()->findOrFail($this->editingBookingId);
                $oldUnitId = $booking->unit_id;

                $booking->update($validated);

                if ($oldUnitId && $oldUnitId != $this->unit_id) {
                    $oldUnit = Unit::lockForUpdate()->find($oldUnitId);
                    if ($oldUnit && $oldUnit->status === 'booked') {
                        $oldUnit->update(['status' => 'tersedia']);
                    }
                }

                if ($this->unit_id && $oldUnitId != $this->unit_id) {
                    $newUnit = Unit::lockForUpdate()->find($this->unit_id);
                    if ($newUnit && in_array($newUnit->status, ['tersedia', 'disetujui'])) {
                        $newUnit->update(['status' => 'booked']);
                    }
                }

                $cashflow = CashflowTransaction::where('reference_type', Booking::class)
                    ->where('reference_id', $booking->id)
                    ->first();
                if ($cashflow) {
                    $cashflow->update([
                        'project_id' => $booking->project_id,
                        'amount' => $booking->booking_amount,
                        'transaction_date' => $booking->booking_date,
                        'description' => "Kas Masuk Tanda Jadi / Booking Fee dari {$booking->buyer_name}" . ($booking->unit_id ? " (Unit Kode ID {$booking->unit_id})" : ""),
                        'receipt_photo_path' => $booking->receipt_photo_path ?? $cashflow->receipt_photo_path,
                    ]);
                }

                return $booking;
            });

            ActivityLogger::log('BOOKING_UPDATED', "Data booking atas nama {$booking->buyer_name} (ID #{$booking->id}) telah diperbarui oleh Founder.");

            $msg = 'Data booking atas nama ' . $booking->buyer_name . ' berhasil diperbarui oleh Founder.';
            session()->flash('success', $msg);
            $this->dispatch('notify', ['type' => 'success', 'title' => 'Berhasil!', 'message' => $msg]);
            $this->showModal = false;
            $this->editingBookingId = null;
            return;
        }

        if ($this->booking_amount) {
            $this->booking_amount = (float) preg_replace('/[^0-9]/', '', (string)$this->booking_amount);
        }
        if ($this->dp_amount) {
            $this->dp_amount = (float) preg_replace('/[^0-9]/', '', (string)$this->dp_amount);
        }

        $validated = $this->validate();
        $bookingData = array_merge($validated, [
            'unit_id' => $this->unit_id ? (int)$this->unit_id : null,
            'dp_amount' => (float)($this->dp_amount ?: 0),
            'status' => 'active',
            'created_by' => Auth::id(),
        ]);

        if ($this->receipt_photo) {
            $bookingData['receipt_photo_path'] = \App\Services\ImageCompressor::compressAndStore($this->receipt_photo, 'receipts/bookings');
        }
        unset($bookingData['receipt_photo']);

        DB::transaction(function () use ($bookingData) {
            $booking = Booking::create($bookingData);

            if ($this->booking_amount > 0) {
                CashflowTransaction::create([
                    'project_id' => $this->project_id,
                    'type' => 'masuk',
                    'category' => 'penjualan_unit',
                    'amount' => $this->booking_amount,
                    'transaction_date' => $this->booking_date,
                    'description' => "Kas Masuk Tanda Jadi / Booking Fee dari {$this->buyer_name}" . ($this->unit_id ? " (Unit Kode ID {$this->unit_id})" : ""),
                    'reference_type' => Booking::class,
                    'reference_id' => $booking->id,
                    'created_by' => Auth::id(),
                ]);
            }

            if ($this->unit_id) {
                $unit = Unit::lockForUpdate()->find($this->unit_id);
                if ($unit && in_array($unit->status, ['tersedia', 'disetujui'])) {
                    $unit->update(['status' => 'booked']);
                }
            }
        });

        ActivityLogger::log('BOOKING_CREATED', "Booking fee baru atas nama {$this->buyer_name} tercatat sebesar Rp " . number_format($this->booking_amount, 0, ',', '.'));

        $msg = 'Tanda Jadi / Booking Fee berhasil dicatat dan arus kas diperbarui.';
        session()->flash('success', $msg);
        $this->dispatch('notify', ['type' => 'success', 'title' => 'Berhasil!', 'message' => $msg]);
        $this->showModal = false;
    }

    public function deleteBooking($id): void
    {
        $user = Auth::user();
        if (!$user->isSuperAdmin()) {
            session()->flash('error', 'Hanya Founder dan Supervisor yang berhak menghapus data booking.');
            return;
        }

        [$buyerName, $receiptPath] = DB::transaction(function () use ($id) {
            $booking = Booking::with('unit')->lockForUpdate()->findOrFail((int) $id);
            $buyerName = $booking->buyer_name;
            $receiptPath = $booking->receipt_photo_path;

            if ($booking->unit && \App\Enums\UnitStatus::isBooked($booking->unit->status)) {
                $booking->unit->update(['status' => \App\Enums\UnitStatus::TERSEDIA->value]);
            }

            CashflowTransaction::where('reference_type', Booking::class)
                ->where('reference_id', $booking->id)
                ->delete();

            $booking->delete();

            return [$buyerName, $receiptPath];
        });

        if ($receiptPath) {
            Storage::disk('public')->delete($receiptPath);
        }

        ActivityLogger::log('BOOKING_DELETED', "Data booking atas nama {$buyerName} (ID #{$id}) telah dihapus oleh " . $user->name);

        session()->flash('success', 'Data booking atas nama ' . $buyerName . ' berhasil dihapus.');
    }

    public function cancelBooking($id): void
    {
        $this->deleteBooking($id);
    }

    // In-System DP Approval Workflow for Finance & Founder / Supervisor (Req #2)
    public function approveDp(int $bookingId): void
    {
        $user = Auth::user();
        if (!$user->isFinance() && !$user->isAdminOrFounder()) {
            session()->flash('error', 'Hanya Finance dan Admin Utama yang berhak menyetujui Tanda Jadi booking.');
            return;
        }

        $result = \Illuminate\Support\Facades\DB::transaction(function () use ($bookingId, $user) {
            $booking = Booking::with('unit')->lockForUpdate()->findOrFail($bookingId);

            if ($booking->status !== 'active') {
                return ['already_processed' => true, 'booking' => $booking];
            }

            $totalDp = (float) ($booking->dp_amount > 0 ? $booking->dp_amount : $booking->booking_amount);

            // 1. Record incoming Cashflow transaction
            CashflowTransaction::create([
                'project_id' => $booking->project_id,
                'type' => 'masuk',
                'category' => 'pembayaran_cicilan_pembeli',
                'amount' => $totalDp,
                'transaction_date' => now()->toDateString(),
                'description' => "Persetujuan DP Pembeli di Sistem: {$booking->buyer_name}" . ($booking->unit ? " (Unit {$booking->unit->code})" : ""),
                'reference_type' => Booking::class,
                'reference_id' => $booking->id,
                'created_by' => $user->id,
            ]);

            // 2. Update booking and unit statuses
            $booking->update([
                'status' => 'converted',
                'dp_amount' => $totalDp,
                'notes' => ($booking->notes ? $booking->notes . ' | ' : '') . 'DP disetujui oleh ' . $user->name . ' pada ' . now()->format('d/m/Y H:i'),
            ]);

            if ($booking->unit) {
                $booking->unit->update(['status' => 'booked']);
            }

            return ['already_processed' => false, 'booking' => $booking, 'totalDp' => $totalDp];
        });

        if ($result['already_processed']) {
            session()->flash('error', 'Booking ini sudah diproses sebelumnya dan tidak dapat disetujui ulang.');
            return;
        }

        $booking = $result['booking'];
        $totalDp = $result['totalDp'];
        session()->flash('success', 'DP Booking atas nama ' . $booking->buyer_name . ' berhasil disetujui di sistem dan dicatat ke Arus Kas Masuk (Rp ' . number_format($totalDp, 0, ',', '.') . ')!');
    }

    public function rejectDp(int $bookingId): void
    {
        $user = Auth::user();
        if (!$user->isFinance() && !$user->isAdminOrFounder()) {
            $err = 'Hanya Finance dan Admin Utama yang berhak menolak Tanda Jadi booking.';
            session()->flash('error', $err);
            $this->dispatch('notify', ['type' => 'error', 'title' => 'Akses Ditolak', 'message' => $err]);
            return;
        }

        $buyerName = DB::transaction(function () use ($bookingId, $user) {
            $booking = Booking::with('unit')->lockForUpdate()->findOrFail($bookingId);

            // 1. Update booking status to cancelled
            $booking->update([
                'status' => 'cancelled',
                'notes' => ($booking->notes ? $booking->notes . ' | ' : '') . 'Booking ditolak oleh ' . $user->name . ' pada ' . now()->format('d/m/Y H:i'),
            ]);

            // 2. Revert unit status back to tersedia
            $targetUnitId = $booking->unit_id ?: ($booking->unit->id ?? null);
            if ($targetUnitId) {
                \App\Models\UnitInstallment::where('unit_id', $targetUnitId)
                    ->where('status', '!=', 'dibatalkan')
                    ->update(['status' => 'dibatalkan']);

                \App\Models\PriceProposal::where('unit_id', $targetUnitId)
                    ->whereIn('status', ['menunggu', 'disetujui'])
                    ->update(['status' => 'ditolak']);

                Unit::where('id', $targetUnitId)->update(['status' => 'tersedia']);
            }

            return $booking->buyer_name;
        });

        \App\Services\ActivityLogger::log('BOOKING_REJECTED', "Booking atas nama {$buyerName} ditolak oleh {$user->name} ({$user->role}). Status unit dikembalikan menjadi tersedia.");

        $msg = 'Booking atas nama ' . $buyerName . ' berhasil ditolak dan status unit dikembalikan menjadi tersedia.';
        session()->flash('success', $msg);
        $this->dispatch('notify', ['type' => 'success', 'title' => 'Berhasil!', 'message' => $msg]);
    }

    public function cancelApprovedDp(int $bookingId): void
    {
        $user = Auth::user();
        if (!$user->isFinance() && !$user->isAdminOrFounder()) {
            $err = 'Hanya Finance dan Admin Utama yang berhak membatalkan atau merefund DP yang telah disetujui.';
            session()->flash('error', $err);
            $this->dispatch('notify', ['type' => 'error', 'title' => 'Akses Ditolak', 'message' => $err]);
            return;
        }

        $result = DB::transaction(function () use ($bookingId, $user) {
            $booking = Booking::with('unit')->lockForUpdate()->findOrFail($bookingId);

            if ($booking->status !== 'converted') {
                return ['invalid_status' => true, 'buyer_name' => $booking->buyer_name];
            }

            $refundAmount = (float) ($booking->dp_amount > 0 ? $booking->dp_amount : $booking->booking_amount);

            // 1. Record Outgoing Cashflow transaction (Refund)
            if ($refundAmount > 0) {
                CashflowTransaction::create([
                    'project_id' => $booking->project_id,
                    'type' => 'keluar',
                    'category' => 'lainnya',
                    'amount' => $refundAmount,
                    'transaction_date' => now()->toDateString(),
                    'description' => "Pengembalian / Refund DP Booking Pembeli: {$booking->buyer_name}" . ($booking->unit ? " (Unit {$booking->unit->code})" : ""),
                    'reference_type' => Booking::class,
                    'reference_id' => $booking->id,
                    'created_by' => Auth::id(),
                ]);
            }

            $targetUnitId = $booking->unit_id ?: ($booking->unit->id ?? null);

            // 2. Update booking and unit statuses
            $booking->update([
                'status' => 'refunded',
                'notes' => ($booking->notes ? $booking->notes . ' | ' : '') . 'DP dibatalkan/direfund oleh ' . $user->name . ' pada ' . now()->format('d/m/Y H:i'),
            ]);

            if ($targetUnitId) {
                \App\Models\UnitInstallment::where('unit_id', $targetUnitId)
                    ->where('status', '!=', 'dibatalkan')
                    ->update(['status' => 'dibatalkan']);

                \App\Models\PriceProposal::where('unit_id', $targetUnitId)
                    ->whereIn('status', ['menunggu', 'disetujui'])
                    ->update(['status' => 'ditolak']);

                Unit::where('id', $targetUnitId)->update(['status' => 'tersedia']);
            }

            return ['invalid_status' => false, 'buyer_name' => $booking->buyer_name];
        });

        if ($result['invalid_status']) {
            session()->flash('error', 'Hanya booking dengan status DP ACC yang dapat dibatalkan/direfund.');
            return;
        }

        $buyerName = $result['buyer_name'];
        \App\Services\ActivityLogger::log('BOOKING_REFUNDED', "DP Booking atas nama {$buyerName} dibatalkan/direfund oleh {$user->name} ({$user->role}). Pengeluaran kas refund dicatat dan unit kembali tersedia.");

        $msg = 'DP Booking atas nama ' . $buyerName . ' berhasil dibatalkan/direfund. Pengeluaran kas telah dicatat dan unit kembali tersedia.';
        session()->flash('success', $msg);
        $this->dispatch('notify', ['type' => 'success', 'title' => 'Berhasil!', 'message' => $msg]);
    }

    public function render()
    {
        $query = Booking::query()
            ->with(['project', 'unit.project', 'creator']);

        if ($this->projectFilter) {
            $query->where('project_id', $this->projectFilter);
        }

        if ($this->typeFilter) {
            $query->where('booking_type', $this->typeFilter);
        }

        if ($this->statusFilter) {
            $query->where('status', $this->statusFilter);
        }

        if ($this->search) {
            $term = '%' . trim($this->search) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('buyer_name', 'like', $term)
                  ->orWhere('buyer_phone', 'like', $term)
                  ->orWhereHas('unit', function ($unitQ) use ($term) {
                      $unitQ->where('code', 'like', $term);
                  })
                  ->orWhereHas('project', function ($projQ) use ($term) {
                      $projQ->where('name', 'like', $term);
                  });
            });
        }

        if ($this->datePeriod !== 'all') {
            $this->applyDatePeriodFilter($query, 'booking_date');
        }

        $bookings = $query->latest('id')->paginate(10);
        $projects = Project::orderBy('name')->get();
        $units = $this->project_id ? Unit::where('project_id', $this->project_id)->orderBy('code')->get() : collect();

        $bookingStats = Booking::whereIn('status', ['active', 'converted'])
            ->selectRaw("COUNT(*) as cnt, COALESCE(SUM(booking_amount), 0) + COALESCE(SUM(CASE WHEN status = 'converted' THEN dp_amount ELSE 0 END), 0) as total_amt")
            ->first();
        $totalBookingDpAmount = (float) ($bookingStats->total_amt ?? 0);
        $totalBookingCount = (int) ($bookingStats->cnt ?? 0);

        return view('livewire.bookings.index', [
            'bookings' => $bookings,
            'projects' => $projects,
            'availableUnits' => $units,
            'totalBookingDpAmount' => $totalBookingDpAmount,
            'totalBookingCount' => $totalBookingCount,
            'showImageModal' => $this->showImageModal,
            'imageModalUrl' => $this->imageModalUrl,
            'imageModalTitle' => $this->imageModalTitle,
            'receipt_photo' => $this->receipt_photo,
            'search' => $this->search,
            'datePeriod' => $this->datePeriod,
            'startDate' => $this->startDate,
            'endDate' => $this->endDate,
        ])->layout('components.layouts.app', ['title' => 'Manajemen Booking & DP Pembeli']);
    }
}
