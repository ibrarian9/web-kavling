<?php

namespace App\Livewire;

use App\Models\Booking;
use App\Models\OfficialDocument;
use App\Models\Project;
use App\Models\Unit;
use App\Models\Worker;
use Livewire\Component;

class GlobalSearch extends Component
{
    public bool $isOpen = false;
    public string $query = '';

    protected $listeners = ['openGlobalSearch' => 'openModal'];

    public function openModal(): void
    {
        $this->isOpen = true;
        $this->query = '';
    }

    public function closeModal(): void
    {
        $this->isOpen = false;
        $this->query = '';
    }

    public function render()
    {
        $results = [
            'menus' => [],
            'units' => [],
            'projects' => [],
            'bookings' => [],
            'workers' => [],
            'documents' => [],
        ];

        $q = trim($this->query);

        // Predefined App Menus (strictly aligned with role authorization)
        $u = auth()->user();
        $isFounder = (bool) $u?->isFounder();
        $isSuperAdmin = (bool) $u?->isSuperAdmin();
        $isAdmin = (bool) $u?->isAdmin();
        $isFinance = (bool) $u?->isFinance();
        $isMarketing = (bool) $u?->isMarketing();
        $isPengawas = (bool) $u?->isPengawasProject();
        $isAdminOrFounder = (bool) $u?->isAdminOrFounder();

        $allMenus = [
            ['title' => 'Dashboard Utama', 'category' => 'Menu', 'url' => route('dashboard'), 'icon' => 'home'],
            ['title' => 'Proyek Properti', 'category' => 'Menu', 'url' => route('projects.index'), 'icon' => 'office-building'],
            ['title' => 'Unit Kavling & Rumah', 'category' => 'Menu', 'url' => route('units.index'), 'icon' => 'home'],
            ...($u && !$isAdmin && !$isMarketing && !$isPengawas ? [
                ['title' => 'Booking Fee & DP', 'category' => 'Menu', 'url' => route('bookings.index'), 'icon' => 'cash'],
                ['title' => 'Pengajuan & Approval Proposal', 'category' => 'Menu', 'url' => route('proposals.index'), 'icon' => 'clipboard-check'],
                ['title' => 'Cicilan Pembeli & Skema', 'category' => 'Menu', 'url' => route('installments.index'), 'icon' => 'credit-card'],
                ['title' => 'Pembayaran Lahan Proyek', 'category' => 'Menu', 'url' => route('land-payments.index'), 'icon' => 'office-building'],
            ] : []),
            ...($u && !$isAdmin && !$isPengawas ? [
                ['title' => 'Surat Resmi SPP (PDF)', 'category' => 'Menu', 'url' => route('documents.index'), 'icon' => 'document-text'],
            ] : []),
            ...($isFounder ? [
                ['title' => 'Surat Penawaran (Kavling & Tanah)', 'category' => 'Menu', 'url' => route('offer-letters.index'), 'icon' => 'document-text'],
                ['title' => 'Proyek Luar (Non-Kavling)', 'category' => 'Menu', 'url' => route('external-projects.index'), 'icon' => 'office-building'],
            ] : []),
            ...($isAdminOrFounder ? [
                ['title' => 'Refund Unit & Surat Refund', 'category' => 'Menu', 'url' => route('unit-refunds.index'), 'icon' => 'document-text'],
            ] : []),
            ...($isAdminOrFounder || $isFinance ? [
                ['title' => 'Kwitansi Pembayaran Umum', 'category' => 'Menu', 'url' => route('general-receipts.index'), 'icon' => 'receipt'],
            ] : []),
            ...($u && !$isPengawas ? [
                ['title' => 'Daily Activity Report', 'category' => 'Menu', 'url' => route('daily-activity-reports.index'), 'icon' => 'chart-bar'],
            ] : []),
            ...($isFounder || $isFinance ? [
                ['title' => 'Arus Kas Global & Konsolidasi', 'category' => 'Menu', 'url' => route('cashflow.index'), 'icon' => 'chart-bar'],
            ] : []),
            ...($isSuperAdmin || $isFinance ? [
                ['title' => 'Hutang & Piutang Perusahaan', 'category' => 'Menu', 'url' => route('payables.index'), 'icon' => 'cash'],
                ['title' => 'Invoice Manual', 'category' => 'Menu', 'url' => route('manual-invoices.index'), 'icon' => 'receipt'],
                ['title' => 'Penggajian Karyawan & Slip Gaji', 'category' => 'Menu', 'url' => route('employee-salaries.index'), 'icon' => 'banknotes'],
            ] : []),
            ...($u && !$isMarketing ? [
                ['title' => 'Mandor & Tukang Lapangan', 'category' => 'Menu', 'url' => route('workers.index'), 'icon' => 'user-group'],
            ] : []),
            ...($u && !$isAdmin && !$isMarketing ? [
                ['title' => 'Laporan Belanja & Upah', 'category' => 'Menu', 'url' => route('field-expenses.index'), 'icon' => 'shopping-cart'],
            ] : []),
            ...($isFounder ? [
                ['title' => 'Profil', 'category' => 'Menu', 'url' => route('profile.index'), 'icon' => 'user'],
            ] : []),
            ['title' => 'Tutorial & Panduan Sistem', 'category' => 'Menu', 'url' => route('tutorial.index'), 'icon' => 'academic-cap'],
        ];

        if ($q === '') {
            $results['menus'] = array_slice($allMenus, 0, 5);
        } else {
            $s = '%' . strtolower($q) . '%';

            // Filter menus
            $results['menus'] = array_values(array_filter($allMenus, function ($m) use ($q) {
                return stripos($m['title'], $q) !== false || stripos($m['category'], $q) !== false;
            }));

            // Scope projects for Pengawas Project to only their assigned projects
            $assignedProjectIds = null;
            if ($isPengawas && $u) {
                $assignedProjectIds = \App\Models\WorkerAssignment::where('user_id', $u->id)
                    ->where('status', 'active')
                    ->pluck('project_id')
                    ->all();
            }

            // Filter Units
            $unitQuery = Unit::with('project')
                ->where(function ($queryBuilder) use ($s) {
                    $queryBuilder->where('code', 'like', $s)
                        ->orWhere('category', 'like', $s)
                        ->orWhere('type', 'like', $s)
                        ->orWhere('status', 'like', $s)
                        ->orWhereHas('project', function ($pq) use ($s) {
                            $pq->where('name', 'like', $s);
                        });
                });
            if ($assignedProjectIds !== null) {
                $unitQuery->whereIn('project_id', $assignedProjectIds);
            }
            $results['units'] = $unitQuery->take(5)->get();

            // Filter Projects
            $projQuery = Project::where(function ($pq) use ($s) {
                $pq->where('name', 'like', $s)
                    ->orWhere('location', 'like', $s);
            });
            if ($assignedProjectIds !== null) {
                $projQuery->whereIn('id', $assignedProjectIds);
            }
            $results['projects'] = $projQuery->take(4)->get();

            // Filter Bookings / Buyers (Hidden for Admin, Marketing, and Pengawas Project)
            if ($u && !$isAdmin && !$isMarketing && !$isPengawas) {
                $results['bookings'] = Booking::with(['unit', 'project'])
                    ->where(function ($bq) use ($s) {
                        $bq->where('buyer_name', 'like', $s)
                            ->orWhere('buyer_phone', 'like', $s);
                    })
                    ->take(4)
                    ->get();
            }

            // Filter Workers / Mandor (Hidden for Marketing)
            if ($u && !$isMarketing) {
                $results['workers'] = Worker::where(function ($wq) use ($s) {
                    $wq->where('name', 'like', $s)
                        ->orWhere('phone', 'like', $s)
                        ->orWhere('specialty', 'like', $s);
                })
                    ->take(4)
                    ->get();
            }

            // Filter Official Documents (SPP) (Hidden for Admin and Pengawas Project)
            if ($u && !$isAdmin && !$isPengawas) {
                $results['documents'] = OfficialDocument::where(function ($dq) use ($s) {
                    $dq->where('document_number', 'like', $s)
                        ->orWhere('buyer_name', 'like', $s);
                })
                    ->take(4)
                    ->get();
            }
        }

        return view('livewire.global-search', [
            'results' => $results,
        ]);
    }
}
