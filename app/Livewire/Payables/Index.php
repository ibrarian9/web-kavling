<?php

namespace App\Livewire\Payables;

use App\Models\CashflowTransaction;
use App\Models\CompanyDebt;
use App\Models\CompanyDebtPayment;
use App\Models\CompanyReceivable;
use App\Models\Project;
use App\Models\ReceivablePayment;
use App\Models\Unit;
use App\Models\UnitCommission;
use App\Models\User;
use App\Models\WeeklyMaterialPurchase;
use App\Models\Worker;
use App\Models\WorkerSalaryPayment;
use App\Models\WorkerUnitPayroll;
use Illuminate\Support\Facades\DB;
use Illuminate\Pagination\LengthAwarePaginator;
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

    public string $activeTab = 'material_bills'; // 'material_bills', 'worker_payrolls', 'unit_commissions', 'company_receivables', 'settled_history'

    // Filter properties
    public string $search = '';
    public string $filter_project_id = '';
    public string $filter_status = 'belum_lunas'; // 'belum_lunas', 'lunas', 'all'

    protected $queryString = [
        'activeTab' => ['except' => 'material_bills'],
        'search' => ['except' => ''],
        'filter_project_id' => ['except' => ''],
        'filter_status' => ['except' => 'belum_lunas'],
        'datePeriod' => ['except' => 'all'],
        'startDate' => ['except' => ''],
        'endDate' => ['except' => ''],
    ];

    // Settlement Modal Properties for Material Bill (Tab 1)
    public bool $showSettleModal = false;
    public ?int $settlingMaterialId = null;
    public string $settle_payment_date = '';
    public string $settle_payment_method = 'Transfer Bank';
    public string $settle_notes = '';
    public $settle_receipt_photo = null;

    // Settlement Modal Properties for Worker Wage (Tab 2)
    public bool $showWorkerPaymentModal = false;
    public ?int $settlingPayrollId = null;
    public float $worker_payment_amount = 0;
    public string $worker_payment_date = '';
    public string $worker_payment_method = 'Transfer Bank';
    public string $worker_payment_notes = '';

    // Create New Payable Bill Modal Properties (General Operational Debt)
    public bool $showCreateBillModal = false;
    public string $new_project_id = '';
    public string $new_unit_id = '';
    public string $new_store_name = '';
    public string $new_item_name = '';
    public $new_quantity = 1;
    public string $new_unit_measure = 'paket';
    public $new_unit_price = 0;
    public $new_total_price = 0;
    public string $new_purchase_date = '';
    public string $new_payment_status = 'belum_lunas';
    public string $new_notes = '';
    public $new_receipt_photo = null;

    // Tab 3: Unit Commission Modal Properties (Hutang Komisi Penjual)
    public bool $showCreateCommissionModal = false;
    public string $comm_project_id = '';
    public string $comm_unit_id = '';
    public string $comm_marketing_id = '';
    public string $comm_seller_name = '';
    public string $comm_seller_phone = '';
    public $comm_percentage = 0;
    public $comm_amount = 0;
    public string $comm_notes = '';

    public bool $showSettleCommissionModal = false;
    public ?int $settlingCommissionId = null;
    public float $settle_comm_amount = 0;
    public string $settle_comm_date = '';
    public string $settle_comm_method = 'Transfer Bank';
    public string $settle_comm_notes = '';
    public $settle_comm_photo = null;

    // Tab 4: Company Receivables / Kasbon Modal Properties (Piutang Perusahaan)
    public bool $showCreateReceivableModal = false;
    public string $rec_debtor_type = 'other'; // 'worker', 'user', 'other'
    public string $rec_debtor_name = '';
    public string $rec_worker_id = '';
    public string $rec_user_id = '';
    public $rec_amount = 0;
    public string $rec_loan_date = '';
    public string $rec_notes = '';

    public bool $showPayReceivableModal = false;
    public ?int $settlingReceivableId = null;
    public $pay_rec_amount = 0;
    public string $pay_rec_date = '';
    public string $pay_rec_method = 'Cash / Tunai';
    public string $pay_rec_notes = '';
    public $pay_rec_photo = null;

    // Tab 6 (or new tab): Company Debts Modal Properties (Utang Sub-kon, Vendor & Luar Proyek)
    public bool $showCreateDebtModal = false;
    public string $debt_creditor_type = 'subkon'; // 'subkon', 'vendor', 'operasional_luar', 'talangan_modal', 'lainnya'
    public string $debt_creditor_name = '';
    public string $debt_creditor_phone = '';
    public string $debt_project_id = '';
    public string $debt_title = '';
    public $debt_amount = 0;
    public string $debt_date = '';
    public string $debt_due_date = '';
    public string $debt_notes = '';
    public $debt_attachment = null;

    public bool $showPayDebtModal = false;
    public ?int $settlingDebtId = null;
    public $pay_debt_amount = 0;
    public string $pay_debt_date = '';
    public string $pay_debt_method = 'Transfer Bank';
    public string $pay_debt_notes = '';
    public $pay_debt_photo = null;

    // Universal Media Viewer Modal
    public bool $showViewerModal = false;
    public string $viewerType = 'auto';
    public string $viewerUrl = '';
    public string $viewerTitle = '';

    public function openViewerModal(string $type, string $url, string $title = ''): void
    {
        $this->viewerType = $type;
        $this->viewerUrl = $url;
        $this->viewerTitle = $title ?: 'Pratinjau Berkas & Dokumen';
        $this->showViewerModal = true;
    }

    public function closeViewerModal(): void
    {
        $this->showViewerModal = false;
        $this->viewerType = 'auto';
        $this->viewerUrl = '';
        $this->viewerTitle = '';
    }

    public function mount()
    {
        $user = auth()->user();
        if (!$user) {
            return redirect()->route('login');
        }
        if ($user->isMarketing() || $user->isAdmin() || $user->isPengawasProject()) {
            abort(403, 'Akses modul Hutang & Piutang tidak diizinkan untuk role Anda.');
        }

        $this->settle_payment_date = now()->toDateString();
        $this->worker_payment_date = now()->toDateString();
        $this->new_purchase_date = now()->toDateString();
        $this->settle_comm_date = now()->toDateString();
        $this->rec_loan_date = now()->toDateString();
        $this->pay_rec_date = now()->toDateString();
        $this->debt_date = now()->toDateString();
        $this->pay_debt_date = now()->toDateString();
    }

    public function resetAllPages(): void
    {
        $this->resetPage();
        $this->resetPage('wrk_page');
        $this->resetPage('com_page');
        $this->resetPage('rec_page');
        $this->resetPage('debt_page');
        $this->resetPage('his_page');
    }

    public function updatingSearch(): void
    {
        $this->resetAllPages();
    }

    public function updatingFilterProjectId(): void
    {
        $this->resetAllPages();
    }

    public function updatingFilterStatus(): void
    {
        $this->resetAllPages();
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
        $this->resetAllPages();
    }

    // --- TAB 1 ACTIONS (Belanja Toko & Operational Debt) ---
    public function openCreateBillModal(): void
    {
        $user = auth()->user();
        if (!$user || (!$user->isAdminOrFounder() && !$user->isFinance())) {
            session()->flash('error', 'Hanya Founder dan Tim Finance yang berhak mencatat tagihan operasional.');
            return;
        }

        $this->resetValidation();
        $this->new_project_id = '';
        $this->new_unit_id = '';
        $this->new_store_name = '';
        $this->new_item_name = '';
        $this->new_quantity = 1;
        $this->new_unit_measure = 'paket';
        $this->new_unit_price = 0;
        $this->new_total_price = 0;
        $this->new_purchase_date = now()->toDateString();
        $this->new_payment_status = 'belum_lunas';
        $this->new_notes = '';
        $this->new_receipt_photo = null;
        $this->showCreateBillModal = true;
    }

    public function updatedNewQuantity(): void
    {
        $qty = is_numeric($this->new_quantity) ? (float)$this->new_quantity : 0;
        $price = is_numeric($this->new_unit_price) ? (float)$this->new_unit_price : 0;
        $this->new_total_price = $qty * $price;
    }

    public function updatedNewUnitPrice(): void
    {
        $qty = is_numeric($this->new_quantity) ? (float)$this->new_quantity : 0;
        $price = is_numeric($this->new_unit_price) ? (float)$this->new_unit_price : 0;
        $this->new_total_price = $qty * $price;
    }

    public function saveNewBill(): void
    {
        $user = auth()->user();
        if (!$user || (!$user->isAdminOrFounder() && !$user->isFinance())) {
            session()->flash('error', 'Hanya Founder dan Tim Finance yang berhak mencatat tagihan operasional.');
            return;
        }

        $this->validate([
            'new_purchase_date' => 'required|date',
            'new_item_name' => 'required|string|max:255',
            'new_store_name' => 'nullable|string|max:255',
            'new_payment_status' => 'required|in:lunas,belum_lunas',
            'new_quantity' => 'required|numeric|min:0.01',
            'new_unit_measure' => 'required|string|max:50',
            'new_unit_price' => 'required|numeric|min:0',
            'new_receipt_photo' => 'nullable|file|mimes:jpg,jpeg,png,webp,heic,heif,pdf|max:2048',
            'new_notes' => 'nullable|string',
        ]);

        $totalPrice = (float)$this->new_quantity * (float)$this->new_unit_price;
        $projectId = $this->new_project_id ? (int)$this->new_project_id : null;
        $unitId = $this->new_unit_id ? (int)$this->new_unit_id : null;

        $photoPath = null;
        if ($this->new_receipt_photo) {
            $photoPath = \App\Services\ImageCompressor::compressAndStore($this->new_receipt_photo, 'material-receipts');
        }

        DB::transaction(function () use ($projectId, $unitId, $totalPrice, $photoPath, $user) {
            $purchase = WeeklyMaterialPurchase::create([
                'project_id' => $projectId,
                'unit_id' => $unitId,
                'worker_id' => null,
                'pengawas_id' => $user->id,
                'purchase_date' => $this->new_purchase_date,
                'item_name' => $this->new_item_name,
                'store_name' => $this->new_store_name,
                'quantity' => $this->new_quantity,
                'unit_measure' => $this->new_unit_measure,
                'unit_price' => $this->new_unit_price,
                'total_price' => $totalPrice,
                'payment_status' => $this->new_payment_status,
                'paid_at' => $this->new_payment_status === 'lunas' ? $this->new_purchase_date : null,
                'paid_by' => $this->new_payment_status === 'lunas' ? $user->id : null,
                'receipt_photo_path' => $photoPath,
                'notes' => $this->new_notes,
            ]);

            if ($this->new_payment_status === 'lunas') {
                $storeInfo = $this->new_store_name ? " (Toko/Vendor: {$this->new_store_name})" : '';
                $scopeInfo = $projectId ? " (Proyek #{$projectId})" : ' (Operasional Umum / Non-Proyek)';
                $description = "Pelunasan Tagihan Operasional{$scopeInfo}{$storeInfo}: {$this->new_item_name}";

                CashflowTransaction::create([
                    'project_id' => $projectId,
                    'type' => 'keluar',
                    'category' => 'operasional',
                    'amount' => $totalPrice,
                    'transaction_date' => $this->new_purchase_date,
                    'description' => $description,
                    'reference_type' => WeeklyMaterialPurchase::class,
                    'reference_id' => $purchase->id,
                    'receipt_photo_path' => $photoPath,
                    'created_by' => $user->id,
                ]);
            }
        });

        \App\Services\ActivityLogger::log(
            'OPERATIONAL_BILL_CREATED',
            "User {$user->name} mencatat tagihan operasional baru '{$this->new_item_name}' (Rp " . number_format($totalPrice, 0, ',', '.') . ") status " . strtoupper($this->new_payment_status)
        );

        $this->showCreateBillModal = false;
        $msg = "Catatan Tagihan Operasional baru berhasil disimpan!";
        session()->flash('success', $msg);
        $this->dispatch('notify', ['type' => 'success', 'title' => 'Berhasil Dicatat!', 'message' => $msg]);
    }

    public function openSettleModal(int $materialId): void
    {
        $user = auth()->user();
        if (!$user->isAdminOrFounder() && !$user->isFinance()) {
            session()->flash('error', 'Hanya Founder dan Tim Finance yang berhak mengonfirmasi pelunasan tagihan.');
            return;
        }

        $mat = WeeklyMaterialPurchase::with(['unit', 'project'])->findOrFail($materialId);
        $this->settlingMaterialId = $mat->id;
        $this->settle_payment_date = now()->toDateString();
        $this->settle_payment_method = 'Transfer Bank';
        $this->settle_notes = "Pelunasan Tagihan Material: {$mat->item_name} (" . ($mat->store_name ?: 'Toko Material') . ")";
        $this->settle_receipt_photo = null;
        $this->showSettleModal = true;
    }

    public function processMaterialSettlement(): void
    {
        if (!$this->settlingMaterialId) {
            return;
        }

        $user = auth()->user();
        if (!$user->isAdminOrFounder() && !$user->isFinance()) {
            session()->flash('error', 'Hanya Founder dan Tim Finance yang berhak mengonfirmasi pelunasan tagihan.');
            return;
        }

        $this->validate([
            'settle_payment_date' => 'required|date',
            'settle_payment_method' => 'required|string',
            'settle_notes' => 'nullable|string',
            'settle_receipt_photo' => 'nullable|file|mimes:jpg,jpeg,png,webp,heic,heif,pdf|max:2048',
        ]);

        $mat = WeeklyMaterialPurchase::with(['unit', 'project'])->findOrFail($this->settlingMaterialId);

        $photoPath = $mat->receipt_photo_path;
        if ($this->settle_receipt_photo) {
            $photoPath = \App\Services\ImageCompressor::compressAndStore($this->settle_receipt_photo, 'material-receipts');
        }

        $mat = DB::transaction(function () use ($photoPath, $user) {
            $mat = WeeklyMaterialPurchase::with(['unit', 'project'])->lockForUpdate()->findOrFail($this->settlingMaterialId);

            $mat->update([
                'payment_status' => 'lunas',
                'paid_at' => $this->settle_payment_date,
                'paid_by' => $user->id,
                'receipt_photo_path' => $photoPath,
                'notes' => $this->settle_notes ?: $mat->notes,
            ]);

            $storeInfo = $mat->store_name ? " (Toko: {$mat->store_name})" : '';
            $unitCode = $mat->unit ? $mat->unit->code : '-';
            $description = "Pelunasan Tagihan Material Unit {$unitCode}{$storeInfo}: {$mat->item_name} ({$mat->quantity} {$mat->unit_measure})";

            CashflowTransaction::updateOrCreate(
                [
                    'reference_type' => WeeklyMaterialPurchase::class,
                    'reference_id' => $mat->id,
                ],
                [
                    'project_id' => $mat->project_id,
                    'type' => 'keluar',
                    'category' => 'material',
                    'amount' => $mat->total_price,
                    'transaction_date' => $this->settle_payment_date,
                    'description' => $description,
                    'receipt_photo_path' => $photoPath,
                    'created_by' => $user->id,
                ]
            );

            return $mat;
        });

        \App\Services\ActivityLogger::log(
            'MATERIAL_BILL_SETTLED',
            "User {$user->name} melunasi tagihan material toko #MAT-{$mat->id} ({$mat->item_name}) sebesar Rp " . number_format($mat->total_price, 0, ',', '.') . " & tercatat di Arus Kas Global."
        );

        $this->showSettleModal = false;
        $this->settlingMaterialId = null;

        $msg = "Tagihan material '{$mat->item_name}' berhasil dilunasi & dicatat ke Kas Keluar!";
        session()->flash('success', $msg);
        $this->dispatch('notify', ['type' => 'success', 'title' => 'Berhasil Lunas!', 'message' => $msg]);
    }

    // --- TAB 2 ACTIONS (Sisa Upah Worker) ---
    public function openWorkerPaymentModal(int $payrollId): void
    {
        $user = auth()->user();
        if (!$user->isAdminOrFounder() && !$user->isFinance()) {
            session()->flash('error', 'Hanya Founder dan Tim Finance yang berhak mencatat pembayaran upah tukang.');
            return;
        }

        $payroll = WorkerUnitPayroll::with(['worker', 'unit', 'project', 'payments'])->findOrFail($payrollId);
        $remaining = max(0, (float)$payroll->agreed_salary - (float)$payroll->paid_amount);

        $this->settlingPayrollId = $payroll->id;
        $this->worker_payment_amount = $remaining;
        $this->worker_payment_date = now()->toDateString();
        $this->worker_payment_method = 'Transfer Bank';
        $this->worker_payment_notes = "Pembayaran sisa upah: " . ($payroll->notes ?: 'Upah Kontrak Worker') . " (" . ($payroll->worker->name ?? 'Tukang') . ")";
        $this->showWorkerPaymentModal = true;
    }

    public function processWorkerPayment(): void
    {
        if (!$this->settlingPayrollId) {
            return;
        }

        $user = auth()->user();
        if (!$user->isAdminOrFounder() && !$user->isFinance()) {
            session()->flash('error', 'Hanya Founder dan Tim Finance yang berhak mencatat pembayaran upah tukang.');
            return;
        }

        $this->validate([
            'worker_payment_amount' => 'required|numeric|min:1000',
            'worker_payment_date' => 'required|date',
            'worker_payment_method' => 'required|string',
            'worker_payment_notes' => 'nullable|string',
        ]);

        $outcome = DB::transaction(function () use ($user) {
            $payroll = WorkerUnitPayroll::with(['worker', 'unit', 'project'])->lockForUpdate()->findOrFail($this->settlingPayrollId);

            if ($payroll->status === 'lunas' && (float) $payroll->paid_amount >= (float) $payroll->agreed_salary) {
                return ['already_paid' => true, 'worker_name' => $payroll->worker->name ?? ''];
            }

            $salaryPayment = WorkerSalaryPayment::create([
                'uuid' => (string) \Illuminate\Support\Str::uuid(),
                'worker_unit_payroll_id' => $payroll->id,
                'payment_date' => $this->worker_payment_date,
                'amount_gross' => $this->worker_payment_amount,
                'loan_deduction' => 0,
                'amount_paid' => $this->worker_payment_amount,
                'payment_method' => $this->worker_payment_method,
                'notes' => $this->worker_payment_notes,
                'created_by' => $user->id,
            ]);

            $newPaidAmount = (float) $payroll->paid_amount + (float) $this->worker_payment_amount;
            $newStatus = ($newPaidAmount >= (float) $payroll->agreed_salary) ? 'lunas' : 'berjalan';

            $payroll->update([
                'paid_amount' => $newPaidAmount,
                'status' => $newStatus,
            ]);

            $unitCode = $payroll->unit ? $payroll->unit->code : '-';
            $workerName = $payroll->worker ? $payroll->worker->name : 'Tukang';
            $workDesc = $payroll->notes ?: 'Upah Kontrak Worker';
            $description = "Pembayaran Upah Pekerja ({$workerName}) Unit {$unitCode}: {$workDesc}";

            CashflowTransaction::create([
                'project_id' => $payroll->project_id,
                'type' => 'keluar',
                'category' => 'upah_tukang',
                'amount' => $this->worker_payment_amount,
                'transaction_date' => $this->worker_payment_date,
                'description' => $description,
                'reference_type' => WorkerSalaryPayment::class,
                'reference_id' => $salaryPayment->id,
                'created_by' => $user->id,
            ]);

            return ['already_paid' => false, 'worker_name' => $payroll->worker->name ?? ''];
        });

        $this->showWorkerPaymentModal = false;
        $this->settlingPayrollId = null;

        if ($outcome['already_paid']) {
            session()->flash('error', 'Kontrak upah tukang ini sudah berstatus lunas.');
            return;
        }

        $msg = "Pembayaran upah tukang '" . $outcome['worker_name'] . "' sebesar Rp " . number_format($this->worker_payment_amount, 0, ',', '.') . " berhasil dicatat!";
        session()->flash('success', $msg);
        $this->dispatch('notify', ['type' => 'success', 'title' => 'Pembayaran Berhasil!', 'message' => $msg]);
    }

    // --- TAB 3 ACTIONS (Hutang Komisi / Persenan Penjual per Unit) ---
    public function openCreateCommissionModal(): void
    {
        $user = auth()->user();
        if (!$user || (!$user->isAdminOrFounder() && !$user->isFinance())) {
            session()->flash('error', 'Hanya Founder dan Tim Finance yang berhak mencatat hutang komisi penjual.');
            return;
        }

        $this->resetValidation();
        $this->comm_project_id = '';
        $this->comm_unit_id = '';
        $this->comm_marketing_id = '';
        $this->comm_seller_name = '';
        $this->comm_seller_phone = '';
        $this->comm_percentage = 2.5;
        $this->comm_amount = 0;
        $this->comm_notes = '';
        $this->showCreateCommissionModal = true;
    }

    public function updatedCommUnitId(): void
    {
        if ($this->comm_unit_id && (float)$this->comm_percentage > 0) {
            $unit = Unit::find($this->comm_unit_id);
            if ($unit) {
                $this->comm_amount = round(((float)$unit->price * (float)$this->comm_percentage) / 100);
            }
        }
    }

    public function updatedCommPercentage(): void
    {
        if ($this->comm_unit_id && (float)$this->comm_percentage > 0) {
            $unit = Unit::find($this->comm_unit_id);
            if ($unit) {
                $this->comm_amount = round(((float)$unit->price * (float)$this->comm_percentage) / 100);
            }
        }
    }

    public function updatedCommMarketingId(): void
    {
        if ($this->comm_marketing_id) {
            $user = User::find($this->comm_marketing_id);
            if ($user && empty($this->comm_seller_name)) {
                $this->comm_seller_name = $user->name;
                $this->comm_seller_phone = $user->phone ?? '';
            }
        }
    }

    public function saveCommission(): void
    {
        $user = auth()->user();
        if (!$user || (!$user->isAdminOrFounder() && !$user->isFinance())) {
            session()->flash('error', 'Hanya Founder dan Tim Finance yang berhak mencatat komisi penjual.');
            return;
        }

        if ($this->comm_amount) {
            $this->comm_amount = (float) preg_replace('/[^0-9]/', '', (string)$this->comm_amount);
        }

        $this->validate([
            'comm_seller_name' => 'required|string|max:255',
            'comm_amount' => 'required|numeric|min:1000',
            'comm_project_id' => 'nullable|exists:projects,id',
            'comm_unit_id' => 'nullable|exists:units,id',
            'comm_marketing_id' => 'nullable|exists:users,id',
            'comm_percentage' => 'nullable|numeric|min:0|max:100',
            'comm_notes' => 'nullable|string',
        ]);

        $comm = UnitCommission::create([
            'project_id' => $this->comm_project_id ? (int)$this->comm_project_id : null,
            'unit_id' => $this->comm_unit_id ? (int)$this->comm_unit_id : null,
            'marketing_id' => $this->comm_marketing_id ? (int)$this->comm_marketing_id : null,
            'seller_name' => $this->comm_seller_name,
            'seller_phone' => $this->comm_seller_phone,
            'percentage' => $this->comm_percentage ?: 0,
            'commission_amount' => $this->comm_amount,
            'status' => 'belum_dibayar',
            'notes' => $this->comm_notes,
            'created_by' => $user->id,
        ]);

        \App\Services\ActivityLogger::log(
            'COMMISSION_DEBT_CREATED',
            "User {$user->name} mencatat hutang komisi penjual '{$comm->seller_name}' sebesar Rp " . number_format($comm->commission_amount, 0, ',', '.')
        );

        $this->showCreateCommissionModal = false;
        $msg = "Catatan Hutang Komisi Penjual '{$comm->seller_name}' berhasil disimpan!";
        session()->flash('success', $msg);
        $this->dispatch('notify', ['type' => 'success', 'title' => 'Komisi Dicatat!', 'message' => $msg]);
    }

    public function openSettleCommissionModal(int $commissionId): void
    {
        $user = auth()->user();
        if (!$user->isAdminOrFounder() && !$user->isFinance()) {
            session()->flash('error', 'Hanya Founder dan Tim Finance yang berhak mengonfirmasi pembayaran komisi.');
            return;
        }

        $comm = UnitCommission::with(['unit', 'project'])->findOrFail($commissionId);
        $this->settlingCommissionId = $comm->id;
        $this->settle_comm_amount = $comm->remaining_amount;
        $this->settle_comm_date = now()->toDateString();
        $this->settle_comm_method = 'Transfer Bank';
        $this->settle_comm_notes = "Pembayaran Cicilan Komisi Penjual: {$comm->seller_name} (" . ($comm->unit ? $comm->unit->code : 'Unit') . ")";
        $this->settle_comm_photo = null;
        $this->showSettleCommissionModal = true;
    }

    public function processCommissionSettlement(): void
    {
        if (!$this->settlingCommissionId) {
            return;
        }

        $user = auth()->user();
        if (!$user->isAdminOrFounder() && !$user->isFinance()) {
            session()->flash('error', 'Hanya Founder dan Tim Finance yang berhak mengonfirmasi pembayaran komisi.');
            return;
        }

        $comm = UnitCommission::with(['unit', 'project'])->findOrFail($this->settlingCommissionId);

        if ($this->settle_comm_amount) {
            $this->settle_comm_amount = (float) preg_replace('/[^0-9]/', '', (string)$this->settle_comm_amount);
        }

        $this->validate([
            'settle_comm_amount' => 'required|numeric|min:1000|max:' . $comm->remaining_amount,
            'settle_comm_date' => 'required|date',
            'settle_comm_method' => 'required|string',
            'settle_comm_notes' => 'nullable|string',
            'settle_comm_photo' => 'nullable|file|mimes:jpg,jpeg,png,webp,heic,heif,pdf|max:2048',
        ], [
            'settle_comm_amount.max' => 'Nominal pembayaran cicilan komisi tidak boleh melebihi sisa hutang komisi (Rp ' . number_format($comm->remaining_amount, 0, ',', '.') . ').',
        ]);

        $photoPath = null;
        if ($this->settle_comm_photo) {
            $photoPath = \App\Services\ImageCompressor::compressAndStore($this->settle_comm_photo, 'commission-receipts');
        }

        $outcome = DB::transaction(function () use ($photoPath, $user) {
            $lockedComm = UnitCommission::with(['unit', 'project'])->lockForUpdate()->findOrFail($this->settlingCommissionId);

            if ((float) $this->settle_comm_amount > (float) $lockedComm->remaining_amount) {
                return ['exceeded' => true, 'remaining' => (float) $lockedComm->remaining_amount, 'seller_name' => $lockedComm->seller_name];
            }

            $payment = \App\Models\UnitCommissionPayment::create([
                'unit_commission_id' => $lockedComm->id,
                'payment_date' => $this->settle_comm_date,
                'amount' => $this->settle_comm_amount,
                'payment_method' => $this->settle_comm_method,
                'notes' => $this->settle_comm_notes,
                'receipt_photo_path' => $photoPath,
                'created_by' => $user->id,
            ]);

            $unitCode = $lockedComm->unit ? " Unit {$lockedComm->unit->code}" : '';
            $description = "Pembayaran Cicilan Komisi Penjual ({$lockedComm->seller_name}){$unitCode}: Rp " . number_format($this->settle_comm_amount, 0, ',', '.');

            CashflowTransaction::create([
                'project_id' => $lockedComm->project_id,
                'type' => 'keluar',
                'category' => 'operasional',
                'amount' => $this->settle_comm_amount,
                'transaction_date' => $this->settle_comm_date,
                'description' => $description,
                'reference_type' => \App\Models\UnitCommissionPayment::class,
                'reference_id' => $payment->id,
                'receipt_photo_path' => $photoPath,
                'created_by' => $user->id,
            ]);

            $lockedComm->recalculateStatus();

            return ['exceeded' => false, 'seller_name' => $lockedComm->seller_name];
        });

        if ($outcome['exceeded']) {
            $this->addError('settle_comm_amount', 'Nominal melebihi sisa hutang komisi terbaru (Rp ' . number_format($outcome['remaining'], 0, ',', '.') . ').');
            return;
        }

        \App\Services\ActivityLogger::log(
            'COMMISSION_SETTLED',
            "User {$user->name} mencatat pembayaran cicilan komisi '{$outcome['seller_name']}' sebesar Rp " . number_format($this->settle_comm_amount, 0, ',', '.') . " & tercatat di Arus Kas Global."
        );

        $this->showSettleCommissionModal = false;
        $this->settlingCommissionId = null;

        $msg = "Pembayaran cicilan komisi '{$outcome['seller_name']}' sebesar Rp " . number_format($this->settle_comm_amount, 0, ',', '.') . " berhasil dicatat ke Kas Keluar!";
        session()->flash('success', $msg);
        $this->dispatch('notify', ['type' => 'success', 'title' => 'Pembayaran Berhasil!', 'message' => $msg]);
    }

    // --- TAB 4 ACTIONS (Piutang & Kasbon Staf / Worker) ---
    public function openCreateReceivableModal(): void
    {
        $user = auth()->user();
        if (!$user || (!$user->isAdminOrFounder() && !$user->isFinance())) {
            session()->flash('error', 'Hanya Founder dan Tim Finance yang berhak mencatat piutang / kasbon.');
            return;
        }

        $this->resetValidation();
        $this->rec_debtor_type = 'other';
        $this->rec_debtor_name = '';
        $this->rec_worker_id = '';
        $this->rec_user_id = '';
        $this->rec_amount = 0;
        $this->rec_loan_date = now()->toDateString();
        $this->rec_notes = '';
        $this->showCreateReceivableModal = true;
    }

    public function updatedRecWorkerId(): void
    {
        if ($this->rec_worker_id) {
            $w = Worker::find($this->rec_worker_id);
            if ($w) {
                $this->rec_debtor_type = 'worker';
                $this->rec_debtor_name = $w->name . ' (' . ucfirst($w->type) . ')';
            }
        }
    }

    public function updatedRecUserId(): void
    {
        if ($this->rec_user_id) {
            $u = User::find($this->rec_user_id);
            if ($u) {
                $this->rec_debtor_type = 'user';
                $this->rec_debtor_name = $u->name . ' (' . ucfirst($u->role) . ')';
            }
        }
    }

    public function saveReceivable(): void
    {
        $user = auth()->user();
        if (!$user || (!$user->isAdminOrFounder() && !$user->isFinance())) {
            session()->flash('error', 'Hanya Founder dan Tim Finance yang berhak mencatat piutang.');
            return;
        }

        $this->validate([
            'rec_debtor_name' => 'required|string|max:255',
            'rec_amount' => 'required|numeric|min:1000',
            'rec_loan_date' => 'required|date',
            'rec_notes' => 'nullable|string',
        ]);

        $rec = CompanyReceivable::create([
            'debtor_type' => $this->rec_debtor_type,
            'debtor_name' => $this->rec_debtor_name,
            'worker_id' => $this->rec_worker_id ? (int)$this->rec_worker_id : null,
            'user_id' => $this->rec_user_id ? (int)$this->rec_user_id : null,
            'amount' => $this->rec_amount,
            'paid_amount' => 0,
            'loan_date' => $this->rec_loan_date,
            'status' => 'belum_lunas',
            'notes' => $this->rec_notes,
            'created_by' => $user->id,
        ]);

        \App\Services\ActivityLogger::log(
            'COMPANY_RECEIVABLE_CREATED',
            "User {$user->name} mencatat piutang/kasbon baru '{$rec->debtor_name}' sebesar Rp " . number_format($rec->amount, 0, ',', '.')
        );

        $this->showCreateReceivableModal = false;
        $msg = "Catatan piutang/kasbon untuk '{$rec->debtor_name}' berhasil disimpan!";
        session()->flash('success', $msg);
        $this->dispatch('notify', ['type' => 'success', 'title' => 'Piutang Dicatat!', 'message' => $msg]);
    }

    public function openPayReceivableModal(int $receivableId): void
    {
        $user = auth()->user();
        if (!$user->isAdminOrFounder() && !$user->isFinance()) {
            session()->flash('error', 'Hanya Founder dan Tim Finance yang berhak mencatat pengembalian piutang.');
            return;
        }

        $rec = CompanyReceivable::with(['payments'])->findOrFail($receivableId);
        $remaining = max(0, (float)$rec->amount - (float)$rec->paid_amount);

        $this->settlingReceivableId = $rec->id;
        $this->pay_rec_amount = $remaining;
        $this->pay_rec_date = now()->toDateString();
        $this->pay_rec_method = 'Cash / Tunai';
        $this->pay_rec_notes = "Pengembalian piutang / kasbon: {$rec->debtor_name}";
        $this->pay_rec_photo = null;
        $this->showPayReceivableModal = true;
    }

    public function processReceivablePayment(): void
    {
        if (!$this->settlingReceivableId) {
            return;
        }

        $user = auth()->user();
        if (!$user->isAdminOrFounder() && !$user->isFinance()) {
            session()->flash('error', 'Hanya Founder dan Tim Finance yang berhak mencatat pengembalian piutang.');
            return;
        }

        $this->validate([
            'pay_rec_amount' => 'required|numeric|min:1000',
            'pay_rec_date' => 'required|date',
            'pay_rec_method' => 'required|string',
            'pay_rec_notes' => 'nullable|string',
            'pay_rec_photo' => 'nullable|file|mimes:jpg,jpeg,png,webp,heic,heif,pdf|max:2048',
        ]);

        $photoPath = null;
        if ($this->pay_rec_photo) {
            $photoPath = \App\Services\ImageCompressor::compressAndStore($this->pay_rec_photo, 'receivable-receipts');
        }

        $outcome = DB::transaction(function () use ($photoPath, $user) {
            $rec = CompanyReceivable::lockForUpdate()->findOrFail($this->settlingReceivableId);

            if ($rec->status === 'lunas' && (float) $rec->paid_amount >= (float) $rec->amount) {
                return ['already_paid' => true, 'debtor_name' => $rec->debtor_name];
            }

            $payment = ReceivablePayment::create([
                'company_receivable_id' => $rec->id,
                'payment_date' => $this->pay_rec_date,
                'amount' => $this->pay_rec_amount,
                'payment_method' => $this->pay_rec_method,
                'notes' => $this->pay_rec_notes,
                'receipt_photo_path' => $photoPath,
                'created_by' => $user->id,
            ]);

            $newPaid = (float) $rec->paid_amount + (float) $this->pay_rec_amount;
            $newStatus = ($newPaid >= (float) $rec->amount) ? 'lunas' : 'belum_lunas';

            $rec->update([
                'paid_amount' => $newPaid,
                'status' => $newStatus,
            ]);

            // KAS MASUK ke Arus Kas Global saat piutang dikembalikan!
            $description = "Pengembalian Piutang / Kasbon ({$rec->debtor_name}): Rp " . number_format($this->pay_rec_amount, 0, ',', '.');

            CashflowTransaction::create([
                'project_id' => null, // Kas Masuk Global
                'type' => 'masuk',
                'category' => 'lain_lain',
                'amount' => $this->pay_rec_amount,
                'transaction_date' => $this->pay_rec_date,
                'description' => $description,
                'reference_type' => ReceivablePayment::class,
                'reference_id' => $payment->id,
                'receipt_photo_path' => $photoPath,
                'created_by' => $user->id,
            ]);

            return ['already_paid' => false, 'debtor_name' => $rec->debtor_name];
        });

        $this->showPayReceivableModal = false;
        $this->settlingReceivableId = null;

        if ($outcome['already_paid']) {
            session()->flash('error', 'Piutang / kasbon ini sudah berstatus lunas.');
            return;
        }

        \App\Services\ActivityLogger::log(
            'RECEIVABLE_PAYMENT_RECORDED',
            "User {$user->name} mencatat pengembalian piutang '{$outcome['debtor_name']}' sebesar Rp " . number_format($this->pay_rec_amount, 0, ',', '.') . " & masuk Kas Masuk Global."
        );

        $msg = "Pengembalian piutang dari '{$outcome['debtor_name']}' sebesar Rp " . number_format($this->pay_rec_amount, 0, ',', '.') . " berhasil dicatat ke Kas Masuk Global!";
        session()->flash('success', $msg);
        $this->dispatch('notify', ['type' => 'success', 'title' => 'Kas Masuk Diterima!', 'message' => $msg]);
    }

    // --- TAB 6: COMPANY DEBTS (Utang Sub-kon, Vendor & Luar Proyek) ---
    public function openCreateDebtModal(): void
    {
        $user = auth()->user();
        if (!$user || (!$user->isAdminOrFounder() && !$user->isFinance())) {
            session()->flash('error', 'Hanya Founder dan Tim Finance yang berhak mencatat utang perusahaan.');
            return;
        }

        $this->resetValidation();
        $this->debt_creditor_type = 'subkon';
        $this->debt_creditor_name = '';
        $this->debt_creditor_phone = '';
        $this->debt_project_id = '';
        $this->debt_title = '';
        $this->debt_amount = 0;
        $this->debt_date = now()->toDateString();
        $this->debt_due_date = '';
        $this->debt_notes = '';
        $this->debt_attachment = null;
        $this->showCreateDebtModal = true;
    }

    public function saveDebt(): void
    {
        $user = auth()->user();
        if (!$user || (!$user->isAdminOrFounder() && !$user->isFinance())) {
            session()->flash('error', 'Hanya Founder dan Tim Finance yang berhak mencatat utang perusahaan.');
            return;
        }

        $this->validate([
            'debt_creditor_type' => 'required|in:subkon,vendor,operasional_luar,talangan_modal,lainnya',
            'debt_creditor_name' => 'required|string|max:255',
            'debt_creditor_phone' => 'nullable|string|max:50',
            'debt_project_id' => 'nullable|exists:projects,id',
            'debt_title' => 'required|string|max:255',
            'debt_amount' => 'required|numeric|min:1000',
            'debt_date' => 'required|date',
            'debt_due_date' => 'nullable|date',
            'debt_notes' => 'nullable|string',
            'debt_attachment' => 'nullable|file|mimes:jpg,jpeg,png,webp,heic,heif,pdf|max:5120',
        ]);

        $attachmentPath = null;
        if ($this->debt_attachment) {
            $attachmentPath = \App\Services\ImageCompressor::compressAndStore($this->debt_attachment, 'debt-attachments');
        }

        $debt = CompanyDebt::create([
            'creditor_type' => $this->debt_creditor_type,
            'creditor_name' => $this->debt_creditor_name,
            'creditor_phone' => $this->debt_creditor_phone ?: null,
            'project_id' => $this->debt_project_id ? (int)$this->debt_project_id : null,
            'title' => $this->debt_title,
            'amount' => $this->debt_amount,
            'paid_amount' => 0,
            'debt_date' => $this->debt_date,
            'due_date' => $this->debt_due_date ?: null,
            'status' => 'belum_lunas',
            'notes' => $this->debt_notes,
            'attachment_path' => $attachmentPath,
            'created_by' => $user->id,
        ]);

        \App\Services\ActivityLogger::log(
            'COMPANY_DEBT_CREATED',
            "User {$user->name} mencatat utang baru kepada {$debt->creditor_type_label} '{$debt->creditor_name}' ({$debt->title}) sebesar Rp " . number_format($debt->amount, 0, ',', '.')
        );

        $this->showCreateDebtModal = false;
        $msg = "Catatan utang ke '{$debt->creditor_name}' berhasil disimpan!";
        session()->flash('success', $msg);
        $this->dispatch('notify', ['type' => 'success', 'title' => 'Utang Dicatat!', 'message' => $msg]);
    }

    public function openPayDebtModal(int $debtId): void
    {
        $user = auth()->user();
        if (!$user || (!$user->isAdminOrFounder() && !$user->isFinance())) {
            session()->flash('error', 'Hanya Founder dan Tim Finance yang berhak memproses pembayaran utang.');
            return;
        }

        $debt = CompanyDebt::with(['payments'])->findOrFail($debtId);
        $remaining = max(0, (float)$debt->amount - (float)$debt->paid_amount);

        $this->settlingDebtId = $debt->id;
        $this->pay_debt_amount = $remaining;
        $this->pay_debt_date = now()->toDateString();
        $this->pay_debt_method = 'Transfer Bank';
        $this->pay_debt_notes = "Pembayaran utang kepada {$debt->creditor_name} - {$debt->title}";
        $this->pay_debt_photo = null;
        $this->showPayDebtModal = true;
    }

    public function processDebtPayment(): void
    {
        if (!$this->settlingDebtId) {
            return;
        }

        $user = auth()->user();
        if (!$user || (!$user->isAdminOrFounder() && !$user->isFinance())) {
            session()->flash('error', 'Hanya Founder dan Tim Finance yang berhak memproses pembayaran utang.');
            return;
        }

        $this->validate([
            'pay_debt_amount' => 'required|numeric|min:1000',
            'pay_debt_date' => 'required|date',
            'pay_debt_method' => 'required|string',
            'pay_debt_notes' => 'nullable|string',
            'pay_debt_photo' => 'nullable|file|mimes:jpg,jpeg,png,webp,heic,heif,pdf|max:5120',
        ]);

        $photoPath = null;
        if ($this->pay_debt_photo) {
            $photoPath = \App\Services\ImageCompressor::compressAndStore($this->pay_debt_photo, 'debt-receipts');
        }

        $outcome = DB::transaction(function () use ($photoPath, $user) {
            $debt = CompanyDebt::lockForUpdate()->findOrFail($this->settlingDebtId);

            if ($debt->status === 'lunas' && (float) $debt->paid_amount >= (float) $debt->amount) {
                return ['already_paid' => true, 'creditor_name' => $debt->creditor_name, 'title' => $debt->title];
            }

            $payment = CompanyDebtPayment::create([
                'company_debt_id' => $debt->id,
                'payment_date' => $this->pay_debt_date,
                'amount' => $this->pay_debt_amount,
                'payment_method' => $this->pay_debt_method,
                'notes' => $this->pay_debt_notes,
                'receipt_photo_path' => $photoPath,
                'created_by' => $user->id,
            ]);

            $newPaid = (float) $debt->paid_amount + (float) $this->pay_debt_amount;
            $newStatus = ($newPaid >= (float) $debt->amount) ? 'lunas' : 'belum_lunas';

            $debt->update([
                'paid_amount' => $newPaid,
                'status' => $newStatus,
            ]);

            // KAS KELUAR ke Arus Kas Global saat utang dibayarkan!
            $category = match ($debt->creditor_type) {
                'subkon' => 'subkon',
                'operasional_luar' => 'operasional',
                default => 'lain_lain',
            };

            $description = "Pembayaran Utang ({$debt->creditor_name}): {$debt->title} - Rp " . number_format($this->pay_debt_amount, 0, ',', '.');

            CashflowTransaction::create([
                'project_id' => $debt->project_id, // Null jika di luar proyek (Kas Keluar Global)
                'type' => 'keluar',
                'category' => $category,
                'amount' => $this->pay_debt_amount,
                'transaction_date' => $this->pay_debt_date,
                'description' => $description,
                'reference_type' => CompanyDebtPayment::class,
                'reference_id' => $payment->id,
                'receipt_photo_path' => $photoPath,
                'created_by' => $user->id,
            ]);

            return ['already_paid' => false, 'creditor_name' => $debt->creditor_name, 'title' => $debt->title];
        });

        $this->showPayDebtModal = false;
        $this->settlingDebtId = null;

        if ($outcome['already_paid']) {
            session()->flash('error', 'Tagihan utang perusahaan ini sudah berstatus lunas.');
            return;
        }

        \App\Services\ActivityLogger::log(
            'DEBT_PAYMENT_RECORDED',
            "User {$user->name} mencatat pembayaran utang ke '{$outcome['creditor_name']}' ({$outcome['title']}) sebesar Rp " . number_format($this->pay_debt_amount, 0, ',', '.') . " & tercatat di Arus Kas Keluar."
        );

        $msg = "Pembayaran utang ke '{$outcome['creditor_name']}' sebesar Rp " . number_format($this->pay_debt_amount, 0, ',', '.') . " berhasil dicatat ke Arus Kas Keluar!";
        session()->flash('success', $msg);
        $this->dispatch('notify', ['type' => 'success', 'title' => 'Pembayaran Dicatat!', 'message' => $msg]);
    }

    public function deleteDebt(int $id): void
    {
        $user = auth()->user();
        if (!$user->isSuperAdmin()) {
            session()->flash('error', 'Hanya Founder dan Super Admin yang berhak menghapus catatan utang.');
            return;
        }

        $debt = CompanyDebt::findOrFail($id);
        DB::transaction(function () use ($debt) {
            foreach ($debt->payments as $p) {
                CashflowTransaction::where('reference_type', CompanyDebtPayment::class)
                    ->where('reference_id', $p->id)
                    ->delete();
                $p->delete();
            }
            $debt->delete();
        });

        session()->flash('success', 'Catatan utang berhasil dihapus.');
        $this->dispatch('notify', ['type' => 'success', 'title' => 'Dihapus!', 'message' => 'Catatan utang berhasil dihapus.']);
    }

    // --- FOUNDER & SUPERVISOR DELETION METHODS ---
    public function deleteMaterialPurchase(int $id): void
    {
        $user = auth()->user();
        if (!$user->isSuperAdmin()) {
            session()->flash('error', 'Hanya Founder dan Supervisor yang berhak menghapus catatan tagihan material.');
            return;
        }

        $mat = WeeklyMaterialPurchase::findOrFail($id);
        DB::transaction(function () use ($mat) {
            CashflowTransaction::where('reference_type', WeeklyMaterialPurchase::class)
                ->where('reference_id', $mat->id)
                ->delete();
            $mat->delete();
        });

        session()->flash('success', 'Catatan tagihan material berhasil dihapus.');
        $this->dispatch('notify', ['type' => 'success', 'title' => 'Dihapus!', 'message' => 'Catatan tagihan material berhasil dihapus.']);
    }

    public function deleteWorkerPayroll(int $id): void
    {
        $user = auth()->user();
        if (!$user->isSuperAdmin()) {
            session()->flash('error', 'Hanya Founder dan Supervisor yang berhak menghapus kontrak upah worker.');
            return;
        }

        $payroll = WorkerUnitPayroll::findOrFail($id);
        DB::transaction(function () use ($payroll) {
            foreach ($payroll->salaryPayments as $sp) {
                CashflowTransaction::where('reference_type', WorkerSalaryPayment::class)
                    ->where('reference_id', $sp->id)
                    ->delete();
                $sp->delete();
            }
            $payroll->delete();
        });

        session()->flash('success', 'Kontrak upah worker berhasil dihapus.');
        $this->dispatch('notify', ['type' => 'success', 'title' => 'Dihapus!', 'message' => 'Kontrak upah worker berhasil dihapus.']);
    }

    public function deleteCommission(int $id): void
    {
        $user = auth()->user();
        if (!$user->isSuperAdmin()) {
            session()->flash('error', 'Hanya Founder dan Supervisor yang berhak menghapus catatan komisi.');
            return;
        }

        $comm = UnitCommission::findOrFail($id);
        DB::transaction(function () use ($comm) {
            foreach ($comm->payments as $p) {
                CashflowTransaction::where('reference_type', \App\Models\UnitCommissionPayment::class)
                    ->where('reference_id', $p->id)
                    ->delete();
                $p->delete();
            }
            $comm->delete();
        });

        session()->flash('success', 'Catatan hutang komisi penjual berhasil dihapus.');
        $this->dispatch('notify', ['type' => 'success', 'title' => 'Dihapus!', 'message' => 'Catatan hutang komisi penjual berhasil dihapus.']);
    }

    public function deleteReceivable(int $id): void
    {
        $user = auth()->user();
        if (!$user->isSuperAdmin()) {
            session()->flash('error', 'Hanya Founder dan Supervisor yang berhak menghapus catatan piutang/kasbon.');
            return;
        }

        $rec = CompanyReceivable::findOrFail($id);
        DB::transaction(function () use ($rec) {
            foreach ($rec->payments as $p) {
                CashflowTransaction::where('reference_type', ReceivablePayment::class)
                    ->where('reference_id', $p->id)
                    ->delete();
                $p->delete();
            }
            $rec->delete();
        });

        session()->flash('success', 'Catatan piutang berhasil dihapus.');
        $this->dispatch('notify', ['type' => 'success', 'title' => 'Dihapus!', 'message' => 'Catatan piutang berhasil dihapus.']);
    }

    public function render()
    {
        $projects = Project::orderBy('name')->get(['id', 'name']);
        $needsUsersOrWorkers = $this->showCreateBillModal || $this->showCreateCommissionModal || $this->showCreateReceivableModal || $this->showCreateDebtModal;
        $allUsers = $needsUsersOrWorkers ? User::orderBy('name')->get(['id', 'name', 'phone', 'role']) : collect();
        $allWorkers = $needsUsersOrWorkers ? Worker::orderBy('name')->get(['id', 'name', 'type', 'phone']) : collect();

        $emptyPaginator = fn (string $pageName) => new LengthAwarePaginator([], 0, 10, 1, [
            'path' => LengthAwarePaginator::resolveCurrentPath(),
            'pageName' => $pageName,
        ]);

        // 1. Material & Vendor Bills Query (Tab 1)
        if ($this->activeTab === 'material_bills') {
            $materialQuery = WeeklyMaterialPurchase::with(['project', 'unit', 'worker', 'pengawas', 'payer']);

            if ($this->filter_status === 'belum_lunas') {
                $materialQuery->where('payment_status', 'belum_lunas');
            } elseif ($this->filter_status === 'lunas') {
                $materialQuery->where('payment_status', 'lunas');
            }

            if ($this->filter_project_id !== '') {
                $materialQuery->where('project_id', $this->filter_project_id);
            }

            if (trim($this->search) !== '') {
                $s = '%' . trim($this->search) . '%';
                $materialQuery->where(function ($q) use ($s) {
                    $q->where('item_name', 'like', $s)
                        ->orWhere('store_name', 'like', $s)
                        ->orWhereHas('unit', function ($uq) use ($s) {
                            $uq->where('code', 'like', $s);
                        })
                        ->orWhereHas('worker', function ($wq) use ($s) {
                            $wq->where('name', 'like', $s);
                        });
                });
            }

            if ($this->datePeriod !== 'all') {
                $this->applyDatePeriodFilter($materialQuery, 'purchase_date');
            }

            $materialBills = $materialQuery->latest('purchase_date')->latest('id')->paginate(10, ['*'], 'mat_page');
        } else {
            $materialBills = $emptyPaginator('mat_page');
        }

        // Total Unpaid Material Bills KPI + Badge Count (1 query)
        $matKpi = WeeklyMaterialPurchase::where('payment_status', 'belum_lunas')
            ->when($this->filter_project_id, fn($q) => $q->where('project_id', $this->filter_project_id))
            ->selectRaw('COUNT(*) as total_count, COALESCE(SUM(total_price), 0) as total_unpaid')
            ->first();
        $totalUnpaidMaterialBills = (float) ($matKpi->total_unpaid ?? 0);
        $totalUnpaidMaterialBillsCount = (int) ($matKpi->total_count ?? 0);

        // 2. Worker Salary Payables Query (Tab 2)
        if ($this->activeTab === 'worker_payrolls') {
            $workerPayrollQuery = WorkerUnitPayroll::with(['project', 'unit', 'worker', 'salaryPayments'])
                ->whereRaw('agreed_salary > paid_amount');

            if ($this->filter_project_id !== '') {
                $workerPayrollQuery->where('project_id', $this->filter_project_id);
            }

            if (trim($this->search) !== '') {
                $s = '%' . trim($this->search) . '%';
                $workerPayrollQuery->where(function ($q) use ($s) {
                    $q->where('notes', 'like', $s)
                        ->orWhereHas('unit', function ($uq) use ($s) {
                            $uq->where('code', 'like', $s);
                        })
                        ->orWhereHas('worker', function ($wq) use ($s) {
                            $wq->where('name', 'like', $s);
                        });
                });
            }

            if ($this->datePeriod !== 'all') {
                $this->applyDatePeriodFilter($workerPayrollQuery, 'created_at');
            }

            $workerPayrolls = $workerPayrollQuery->latest('created_at')->paginate(10, ['*'], 'wrk_page');
        } else {
            $workerPayrolls = $emptyPaginator('wrk_page');
        }

        // Total Unpaid Worker Wages KPI + Badge Count (1 query)
        $wrkKpi = WorkerUnitPayroll::whereRaw('agreed_salary > paid_amount')
            ->when($this->filter_project_id, fn($q) => $q->where('project_id', $this->filter_project_id))
            ->selectRaw('COUNT(*) as total_count, COALESCE(SUM(agreed_salary - paid_amount), 0) as total_unpaid')
            ->first();
        $totalUnpaidWorkerWages = (float) ($wrkKpi->total_unpaid ?? 0);
        $totalUnpaidWorkerWagesCount = (int) ($wrkKpi->total_count ?? 0);

        // 3. Unit Commissions Query (Tab 3)
        if ($this->activeTab === 'unit_commissions') {
            $commissionQuery = UnitCommission::with(['project', 'unit', 'marketing', 'payer', 'payments']);

            if ($this->filter_status === 'belum_lunas') {
                $commissionQuery->whereIn('status', ['belum_dibayar', 'berjalan']);
            } elseif ($this->filter_status === 'lunas') {
                $commissionQuery->where('status', 'lunas');
            }

            if ($this->filter_project_id !== '') {
                $commissionQuery->where('project_id', $this->filter_project_id);
            }

            if (trim($this->search) !== '') {
                $s = '%' . trim($this->search) . '%';
                $commissionQuery->where(function ($q) use ($s) {
                    $q->where('seller_name', 'like', $s)
                        ->orWhereHas('unit', function ($uq) use ($s) {
                            $uq->where('code', 'like', $s);
                        });
                });
            }

            if ($this->datePeriod !== 'all') {
                $this->applyDatePeriodFilter($commissionQuery, 'created_at');
            }

            $unitCommissions = $commissionQuery->latest('created_at')->paginate(10, ['*'], 'com_page');
        } else {
            $unitCommissions = $emptyPaginator('com_page');
        }

        // Total Unpaid Commissions KPI + Badge Count (include both 'belum_dibayar' & partially paid 'berjalan')
        $commKpi = UnitCommission::whereIn('status', ['belum_dibayar', 'berjalan'])
            ->when($this->filter_project_id, fn($q) => $q->where('project_id', $this->filter_project_id))
            ->selectRaw('COUNT(*) as total_count, COALESCE(SUM(GREATEST(commission_amount - COALESCE(paid_amount, 0), 0)), 0) as total_unpaid')
            ->first();
        $totalUnpaidCommissions = (float) ($commKpi->total_unpaid ?? 0);
        $totalUnpaidCommissionsCount = (int) ($commKpi->total_count ?? 0);

        // 4. Company Receivables Query (Tab 4 - Piutang / Kasbon)
        if ($this->activeTab === 'company_receivables') {
            $receivableQuery = CompanyReceivable::with(['worker', 'user', 'payments']);

            if ($this->filter_status === 'belum_lunas') {
                $receivableQuery->where('status', 'belum_lunas');
            } elseif ($this->filter_status === 'lunas') {
                $receivableQuery->where('status', 'lunas');
            }

            if (trim($this->search) !== '') {
                $s = '%' . trim($this->search) . '%';
                $receivableQuery->where('debtor_name', 'like', $s);
            }

            if ($this->datePeriod !== 'all') {
                $this->applyDatePeriodFilter($receivableQuery, 'loan_date');
            }

            $companyReceivables = $receivableQuery->latest('loan_date')->paginate(10, ['*'], 'rec_page');
        } else {
            $companyReceivables = $emptyPaginator('rec_page');
        }

        // Total Unpaid Company Receivables KPI + Badge Count (1 query)
        $recKpi = CompanyReceivable::where('status', 'belum_lunas')
            ->selectRaw('COUNT(*) as total_count, COALESCE(SUM(amount - paid_amount), 0) as total_unpaid')
            ->first();
        $totalCompanyReceivables = (float) ($recKpi->total_unpaid ?? 0);
        $totalCompanyReceivablesCount = (int) ($recKpi->total_count ?? 0);

        // 5. Company Debts Query (Tab 6 - Utang Sub-kon, Vendor & Luar Proyek)
        if ($this->activeTab === 'company_debts') {
            $debtQuery = CompanyDebt::with(['project', 'creator', 'payments']);

            if ($this->filter_project_id) {
                $debtQuery->where('project_id', $this->filter_project_id);
            }

            if ($this->filter_status === 'belum_lunas') {
                $debtQuery->where('status', 'belum_lunas');
            } elseif ($this->filter_status === 'lunas') {
                $debtQuery->where('status', 'lunas');
            }

            if (trim($this->search) !== '') {
                $s = '%' . trim($this->search) . '%';
                $debtQuery->where(function ($q) use ($s) {
                    $q->where('creditor_name', 'like', $s)
                        ->orWhere('title', 'like', $s)
                        ->orWhere('notes', 'like', $s);
                });
            }

            if ($this->datePeriod !== 'all') {
                $this->applyDatePeriodFilter($debtQuery, 'debt_date');
            }

            $companyDebts = $debtQuery->latest('debt_date')->paginate(10, ['*'], 'debt_page');
        } else {
            $companyDebts = $emptyPaginator('debt_page');
        }

        // Total Unpaid Company Debts KPI + Badge Count (1 query)
        $debtKpi = CompanyDebt::where('status', 'belum_lunas')
            ->when($this->filter_project_id, fn($q) => $q->where('project_id', $this->filter_project_id))
            ->selectRaw('COUNT(*) as total_count, COALESCE(SUM(amount - paid_amount), 0) as total_unpaid')
            ->first();
        $totalUnpaidCompanyDebts = (float) ($debtKpi->total_unpaid ?? 0);
        $totalUnpaidCompanyDebtsCount = (int) ($debtKpi->total_count ?? 0);

        // TOTAL HUTANG PERUSAHAAN = Toko + Upah Worker + Komisi Penjual + Utang Sub-kon/Vendor/Luar Proyek
        $totalCompanyPayables = $totalUnpaidMaterialBills + $totalUnpaidWorkerWages + $totalUnpaidCommissions + $totalUnpaidCompanyDebts;

        // 6. Global Settled History Collection (SQL UNION ALL + paginate IDs + hydrate only <=10 rows on current page)
        if ($this->activeTab === 'settled_history') {
            $term = trim($this->search);
            $termLower = strtolower($term);
            $like = $term !== '' ? '%' . $term . '%' : null;

            $matUnionQ = DB::table('weekly_material_purchases as wmp')
                ->leftJoin('units as u', 'u.id', '=', 'wmp.unit_id')
                ->leftJoin('projects as p', 'p.id', '=', 'wmp.project_id')
                ->where('wmp.payment_status', 'lunas')
                ->when($this->filter_project_id, fn ($q) => $q->where('wmp.project_id', $this->filter_project_id));
            if ($this->datePeriod !== 'all') {
                $matUnionQ->where(function ($mq) {
                    $mq->where(function ($paidQ) {
                        $paidQ->whereNotNull('wmp.paid_at');
                        $this->applyDatePeriodFilter($paidQ, 'wmp.paid_at');
                    })->orWhere(function ($purchQ) {
                        $purchQ->whereNull('wmp.paid_at');
                        $this->applyDatePeriodFilter($purchQ, 'wmp.purchase_date');
                    });
                });
            }
            if ($like !== null && !str_contains('hutang toko material', $termLower)) {
                $matUnionQ->where(function ($q) use ($like) {
                    $q->where('wmp.item_name', 'like', $like)
                      ->orWhere('wmp.store_name', 'like', $like)
                      ->orWhere('wmp.notes', 'like', $like)
                      ->orWhere('u.code', 'like', $like)
                      ->orWhere('p.name', 'like', $like);
                });
            }
            $matUnionQ->selectRaw("'material' as category_type, wmp.id as record_id, SUBSTR(COALESCE(wmp.paid_at, wmp.purchase_date), 1, 10) as sort_date");

            $wageUnionQ = DB::table('worker_salary_payments as wsp')
                ->join('worker_unit_payrolls as wup', 'wup.id', '=', 'wsp.worker_unit_payroll_id')
                ->leftJoin('workers as w', 'w.id', '=', 'wup.worker_id')
                ->leftJoin('units as u', 'u.id', '=', 'wup.unit_id')
                ->when($this->filter_project_id, fn ($q) => $q->where('wup.project_id', $this->filter_project_id));
            if ($this->datePeriod !== 'all') {
                $this->applyDatePeriodFilter($wageUnionQ, 'wsp.payment_date');
            }
            if ($like !== null && !str_contains('upah worker / tukang', $termLower) && !str_contains('pembayaran upah', $termLower)) {
                $wageUnionQ->where(function ($q) use ($like) {
                    $q->where('w.name', 'like', $like)
                      ->orWhere('u.code', 'like', $like)
                      ->orWhere('wsp.payment_method', 'like', $like)
                      ->orWhere('wsp.notes', 'like', $like);
                });
            }
            $wageUnionQ->selectRaw("'worker_wage' as category_type, wsp.id as record_id, SUBSTR(wsp.payment_date, 1, 10) as sort_date");

            $commUnionQ = DB::table('unit_commission_payments as ucp')
                ->join('unit_commissions as uc', 'uc.id', '=', 'ucp.unit_commission_id')
                ->leftJoin('units as u', 'u.id', '=', 'uc.unit_id')
                ->when($this->filter_project_id, fn ($q) => $q->where('uc.project_id', $this->filter_project_id));
            if ($this->datePeriod !== 'all') {
                $this->applyDatePeriodFilter($commUnionQ, 'ucp.payment_date');
            }
            if ($like !== null && !str_contains('komisi penjual unit', $termLower) && !str_contains('cicilan komisi', $termLower)) {
                $commUnionQ->where(function ($q) use ($like) {
                    $q->where('uc.seller_name', 'like', $like)
                      ->orWhere('u.code', 'like', $like)
                      ->orWhere('ucp.payment_method', 'like', $like)
                      ->orWhere('ucp.notes', 'like', $like);
                });
            }
            $commUnionQ->selectRaw("'commission' as category_type, ucp.id as record_id, SUBSTR(ucp.payment_date, 1, 10) as sort_date");

            $recUnionQ = DB::table('receivable_payments as rp')
                ->join('company_receivables as cr', 'cr.id', '=', 'rp.company_receivable_id');
            if ($this->datePeriod !== 'all') {
                $this->applyDatePeriodFilter($recUnionQ, 'rp.payment_date');
            }
            if ($like !== null && !str_contains('pengembalian piutang staf', $termLower) && !str_contains('pengembalian kasbon', $termLower)) {
                $recUnionQ->where(function ($q) use ($like) {
                    $q->where('cr.debtor_name', 'like', $like)
                      ->orWhere('rp.payment_method', 'like', $like)
                      ->orWhere('rp.notes', 'like', $like);
                });
            }
            $recUnionQ->selectRaw("'receivable' as category_type, rp.id as record_id, SUBSTR(rp.payment_date, 1, 10) as sort_date");

            $debtUnionQ = DB::table('company_debt_payments as cdp')
                ->join('company_debts as cd', 'cd.id', '=', 'cdp.company_debt_id')
                ->leftJoin('projects as p', 'p.id', '=', 'cd.project_id')
                ->when($this->filter_project_id, fn ($q) => $q->where('cd.project_id', $this->filter_project_id));
            if ($this->datePeriod !== 'all') {
                $this->applyDatePeriodFilter($debtUnionQ, 'cdp.payment_date');
            }
            if ($like !== null && !str_contains('utang sub-kon / vendor / luar proyek', $termLower) && !str_contains('bayar utang', $termLower)) {
                $debtUnionQ->where(function ($q) use ($like) {
                    $q->where('cd.creditor_name', 'like', $like)
                      ->orWhere('cd.title', 'like', $like)
                      ->orWhere('p.name', 'like', $like)
                      ->orWhere('cdp.payment_method', 'like', $like)
                      ->orWhere('cdp.notes', 'like', $like);
                });
            }
            $debtUnionQ->selectRaw("'company_debt' as category_type, cdp.id as record_id, SUBSTR(cdp.payment_date, 1, 10) as sort_date");

            $unionQuery = $matUnionQ
                ->unionAll($wageUnionQ)
                ->unionAll($commUnionQ)
                ->unionAll($recUnionQ)
                ->unionAll($debtUnionQ);

            $outerQuery = DB::query()->fromSub($unionQuery, 'settled_union');
            $totalSettledCount = (int) (clone $outerQuery)->count();

            $hisPage = LengthAwarePaginator::resolveCurrentPage('his_page');
            $perPage = 10;
            $pageRefs = $outerQuery
                ->orderByDesc('sort_date')
                ->orderByDesc('record_id')
                ->forPage($hisPage, $perPage)
                ->get();

            $idsByType = $pageRefs->groupBy('category_type')->map(fn ($rows) => $rows->pluck('record_id')->all());

            $matsMap = !empty($idsByType['material'])
                ? WeeklyMaterialPurchase::with(['project:id,name', 'unit:id,code', 'worker:id,name', 'pengawas:id,name', 'payer:id,name'])
                    ->whereIn('id', $idsByType['material'])->get()->keyBy('id')
                : collect();

            $spaysMap = !empty($idsByType['worker_wage'])
                ? WorkerSalaryPayment::with(['payroll.project:id,name', 'payroll.unit:id,code', 'payroll.worker:id,name', 'creator:id,name'])
                    ->whereIn('id', $idsByType['worker_wage'])->get()->keyBy('id')
                : collect();

            $commPaysMap = !empty($idsByType['commission'])
                ? \App\Models\UnitCommissionPayment::with(['commission.project:id,name', 'commission.unit:id,code', 'creator:id,name'])
                    ->whereIn('id', $idsByType['commission'])->get()->keyBy('id')
                : collect();

            $recPaysMap = !empty($idsByType['receivable'])
                ? ReceivablePayment::with(['receivable:id,debtor_name', 'creator:id,name'])
                    ->whereIn('id', $idsByType['receivable'])->get()->keyBy('id')
                : collect();

            $debtPaysMap = !empty($idsByType['company_debt'])
                ? CompanyDebtPayment::with(['debt.project:id,name', 'creator:id,name'])
                    ->whereIn('id', $idsByType['company_debt'])->get()->keyBy('id')
                : collect();

            $currentPageItems = collect();
            foreach ($pageRefs as $ref) {
                if ($ref->category_type === 'material' && ($m = $matsMap->get($ref->record_id))) {
                    $currentPageItems->push((object)[
                        'id' => $m->id,
                        'category_type' => 'material',
                        'category_name' => 'Hutang Toko Material',
                        'badge_class' => 'bg-amber-100 text-amber-800 border-amber-200',
                        'title' => $m->item_name . ' (' . ($m->store_name ?: 'Toko Material') . ')',
                        'sub_info' => 'Unit ' . ($m->unit->code ?? '-') . ' • Proyek ' . ($m->project->name ?? 'Operasional Umum'),
                        'date' => $m->paid_at ?? $m->purchase_date,
                        'amount' => (float)$m->total_price,
                        'status_label' => 'LUNAS TOKO',
                        'notes' => $m->notes,
                        'pdf_url' => route('material-purchases.receipt', $m->id),
                        'pdf_title' => 'Resi Material - ' . $m->item_name,
                        'model' => $m,
                    ]);
                } elseif ($ref->category_type === 'worker_wage' && ($sp = $spaysMap->get($ref->record_id))) {
                    $currentPageItems->push((object)[
                        'id' => $sp->id,
                        'category_type' => 'worker_wage',
                        'category_name' => 'Upah Worker / Tukang',
                        'badge_class' => 'bg-blue-100 text-blue-800 border-blue-200',
                        'title' => 'Pembayaran Upah ' . ($sp->payroll->worker->name ?? 'Pekerja'),
                        'sub_info' => 'Unit ' . ($sp->payroll->unit->code ?? '-') . ' • Method: ' . $sp->payment_method,
                        'date' => $sp->payment_date,
                        'amount' => (float)$sp->amount_paid,
                        'status_label' => 'TERBAYAR',
                        'notes' => $sp->notes,
                        'pdf_url' => route('payroll.receipt', $sp->uuid),
                        'pdf_title' => 'Resi Upah Tukang - ' . ($sp->payroll->worker->name ?? 'Pekerja'),
                        'model' => $sp,
                    ]);
                } elseif ($ref->category_type === 'commission' && ($cp = $commPaysMap->get($ref->record_id))) {
                    $currentPageItems->push((object)[
                        'id' => $cp->id,
                        'category_type' => 'commission',
                        'category_name' => 'Komisi Penjual Unit',
                        'badge_class' => 'bg-purple-100 text-purple-800 border-purple-200',
                        'title' => 'Cicilan Komisi ' . ($cp->commission->seller_name ?? 'Penjual'),
                        'sub_info' => 'Unit ' . ($cp->commission->unit->code ?? '-') . ' • Method: ' . $cp->payment_method,
                        'date' => $cp->payment_date,
                        'amount' => (float)$cp->amount,
                        'status_label' => 'TERBAYAR',
                        'notes' => $cp->notes,
                        'pdf_url' => route('receipts.commission-payment', $cp->id),
                        'pdf_title' => 'Resi Komisi - ' . ($cp->commission->seller_name ?? 'Penjual'),
                        'model' => $cp,
                    ]);
                } elseif ($ref->category_type === 'receivable' && ($rp = $recPaysMap->get($ref->record_id))) {
                    $currentPageItems->push((object)[
                        'id' => $rp->id,
                        'category_type' => 'receivable',
                        'category_name' => 'Pengembalian Piutang Staf',
                        'badge_class' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                        'title' => 'Pengembalian Kasbon ' . ($rp->receivable->debtor_name ?? 'Peminjam'),
                        'sub_info' => 'Metode: ' . $rp->payment_method,
                        'date' => $rp->payment_date,
                        'amount' => (float)$rp->amount,
                        'status_label' => 'KAS MASUK DITERIMA',
                        'notes' => $rp->notes,
                        'pdf_url' => route('receipts.receivable-payment', $rp->id),
                        'pdf_title' => 'Kwitansi Pengembalian Kasbon - ' . ($rp->receivable->debtor_name ?? 'Peminjam'),
                        'model' => $rp,
                    ]);
                } elseif ($ref->category_type === 'company_debt' && ($dp = $debtPaysMap->get($ref->record_id))) {
                    $projName = $dp->debt->project ? 'Proyek ' . $dp->debt->project->name : 'Di Luar Proyek';
                    $currentPageItems->push((object)[
                        'id' => $dp->id,
                        'category_type' => 'company_debt',
                        'category_name' => 'Utang Sub-kon / Vendor / Luar Proyek',
                        'badge_class' => 'bg-rose-100 text-rose-800 border-rose-200',
                        'title' => 'Bayar Utang ' . ($dp->debt->creditor_name ?? 'Kreditur') . ' (' . ($dp->debt->title ?? '-') . ')',
                        'sub_info' => $projName . ' • ' . ($dp->debt->creditor_type_label ?? 'Utang') . ' • Method: ' . $dp->payment_method,
                        'date' => $dp->payment_date,
                        'amount' => (float)$dp->amount,
                        'status_label' => 'KAS KELUAR TERBAYAR',
                        'notes' => $dp->notes,
                        'pdf_url' => route('receipts.company-debt-payment', $dp->id),
                        'pdf_title' => 'Resi Pembayaran Utang - ' . ($dp->debt->creditor_name ?? 'Kreditur'),
                        'model' => $dp,
                    ]);
                }
            }

            $paginatedSettledHistory = new LengthAwarePaginator(
                $currentPageItems,
                $totalSettledCount,
                $perPage,
                $hisPage,
                [
                    'path' => LengthAwarePaginator::resolveCurrentPath(),
                    'pageName' => 'his_page',
                ]
            );
        } else {
            $paginatedSettledHistory = $emptyPaginator('his_page');
        }

        $availableUnits = $this->new_project_id ? Unit::where('project_id', $this->new_project_id)->orderBy('code')->get(['id', 'project_id', 'code']) : collect();
        $commAvailableUnits = $this->comm_project_id ? Unit::where('project_id', $this->comm_project_id)->orderBy('code')->get(['id', 'project_id', 'code']) : collect();

        return view('livewire.payables.index', [
            'materialBills' => $materialBills,
            'workerPayrolls' => $workerPayrolls,
            'unitCommissions' => $unitCommissions,
            'companyReceivables' => $companyReceivables,
            'companyDebts' => $companyDebts,
            'settledHistory' => $paginatedSettledHistory,
            'projects' => $projects,
            'allUsers' => $allUsers,
            'allWorkers' => $allWorkers,
            'availableUnits' => $availableUnits,
            'commAvailableUnits' => $commAvailableUnits,
            'totalUnpaidMaterialBills' => $totalUnpaidMaterialBills,
            'totalUnpaidMaterialBillsCount' => $totalUnpaidMaterialBillsCount,
            'totalUnpaidWorkerWages' => $totalUnpaidWorkerWages,
            'totalUnpaidWorkerWagesCount' => $totalUnpaidWorkerWagesCount,
            'totalUnpaidCommissions' => $totalUnpaidCommissions,
            'totalUnpaidCommissionsCount' => $totalUnpaidCommissionsCount,
            'totalUnpaidCompanyDebts' => $totalUnpaidCompanyDebts,
            'totalUnpaidCompanyDebtsCount' => $totalUnpaidCompanyDebtsCount,
            'totalCompanyPayables' => $totalCompanyPayables,
            'totalCompanyReceivables' => $totalCompanyReceivables,
            'totalCompanyReceivablesCount' => $totalCompanyReceivablesCount,
            'showCreateBillModal' => $this->showCreateBillModal,
        ])->layout('components.layouts.app', ['title' => 'Hutang & Piutang Perusahaan']);
    }
}
