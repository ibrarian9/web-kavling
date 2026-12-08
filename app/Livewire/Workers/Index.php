<?php

namespace App\Livewire\Workers;

use App\Models\Worker;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public string $search = '';
    public string $typeFilter = '';
    public string $statusFilter = '';

    // Form modal state
    public bool $showModal = false;
    public ?int $editingId = null;
    public string $name = '';
    public string $phone = '';
    public string $address = '';
    public string $type = 'tukang';
    public string $specialty = '';
    public string $status = 'active';
    public string $notes = '';

    public function mount(): void
    {
        if (auth()->user()?->isMarketing()) {
            abort(403, 'Akses Ditolak. Role Marketing tidak memiliki hak akses ke manajemen pekerja.');
        }
    }

    protected function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:500',
            'type' => 'required|in:mandor,tukang,kontraktor',
            'specialty' => 'nullable|string|max:255',
            'status' => 'required|in:active,inactive',
            'notes' => 'nullable|string|max:1000',
        ];
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        $this->resetValidation();
        $this->reset(['editingId', 'name', 'phone', 'address', 'type', 'specialty', 'status', 'notes']);
        $this->type = 'tukang';
        $this->status = 'active';
        $this->showModal = true;
    }

    protected function pengawasCanManageWorker(Worker $worker): bool
    {
        $user = auth()->user();
        if (!$user || !$user->isPengawasProject()) {
            return true;
        }

        $assignedIds = $user->assignedProjectIds();
        $hasActiveAssignments = $worker->activeAssignments()->exists();
        if (!$hasActiveAssignments) {
            return true;
        }

        return $worker->activeAssignments()->whereIn('project_id', $assignedIds)->exists();
    }

    public function edit(Worker $worker): void
    {
        if (!$this->pengawasCanManageWorker($worker)) {
            $err = 'Akses ditolak. Pekerja ini bertugas pada proyek di luar pengawasan Anda.';
            session()->flash('error', $err);
            $this->dispatch('notify', ['type' => 'error', 'title' => 'Akses Ditolak', 'message' => $err]);
            return;
        }

        $this->resetValidation();
        $this->editingId = $worker->id;
        $this->name = $worker->name;
        $this->phone = $worker->phone ?? '';
        $this->address = $worker->address ?? '';
        $this->type = $worker->type;
        $this->specialty = $worker->specialty ?? '';
        $this->status = $worker->status;
        $this->notes = $worker->notes ?? '';
        $this->showModal = true;
    }

    public function save(): void
    {
        $validated = $this->validate();

        if ($this->editingId) {
            $worker = Worker::findOrFail($this->editingId);
            if (!$this->pengawasCanManageWorker($worker)) {
                $err = 'Akses ditolak. Pekerja ini bertugas pada proyek di luar pengawasan Anda.';
                session()->flash('error', $err);
                $this->dispatch('notify', ['type' => 'error', 'title' => 'Akses Ditolak', 'message' => $err]);
                $this->showModal = false;
                return;
            }
            $worker->update($validated);
            \App\Services\ActivityLogger::log('WORKER_UPDATED', "Data pekerja {$worker->name} ({$worker->type}) diperbarui.");
            $msg = 'Data pekerja berhasil diperbarui.';
            session()->flash('success', $msg);
            $this->dispatch('notify', ['type' => 'success', 'title' => 'Berhasil!', 'message' => $msg]);
        } else {
            $worker = Worker::create($validated);
            \App\Services\ActivityLogger::log('WORKER_CREATED', "Pekerja baru {$worker->name} ({$worker->type}) didaftarkan.");
            $msg = 'Pekerja baru berhasil didaftarkan.';
            session()->flash('success', $msg);
            $this->dispatch('notify', ['type' => 'success', 'title' => 'Berhasil!', 'message' => $msg]);
        }

        $this->showModal = false;
        $this->reset(['editingId', 'name', 'phone', 'address', 'type', 'specialty', 'status', 'notes']);
    }

    // Quick Assignment Modal State
    public bool $showAssignModal = false;
    public ?int $assignWorkerId = null;
    public ?int $assignProjectId = null;
    public ?int $assignUnitId = null;
    public string $assignedRole = 'Mandor Utama Proyek';

    public function toggleStatus(Worker $worker): void
    {
        if (!$this->pengawasCanManageWorker($worker)) {
            $err = 'Akses ditolak. Pekerja ini bertugas pada proyek di luar pengawasan Anda.';
            session()->flash('error', $err);
            $this->dispatch('notify', ['type' => 'error', 'title' => 'Akses Ditolak', 'message' => $err]);
            return;
        }

        $newStatus = $worker->status === 'active' ? 'inactive' : 'active';
        $worker->update(['status' => $newStatus]);
        \App\Services\ActivityLogger::log('WORKER_STATUS_TOGGLED', "Status pekerja {$worker->name} diubah menjadi {$newStatus}.");
        $msg = "Status {$worker->name} diubah menjadi {$newStatus}.";
        session()->flash('success', $msg);
        $this->dispatch('notify', ['type' => 'success', 'title' => 'Berhasil!', 'message' => $msg]);
    }

    public function openAssignModal(Worker $worker): void
    {
        $user = auth()->user();
        $this->assignWorkerId = $worker->id;
        if ($user && $user->isPengawasProject()) {
            $assignedIds = $user->assignedProjectIds();
            $this->assignProjectId = $assignedIds[0] ?? null;
        } else {
            $this->assignProjectId = \App\Models\Project::first()?->id;
        }
        $this->assignUnitId = null;
        $this->assignedRole = $worker->type === 'mandor' ? 'Mandor Utama Proyek' : ($worker->type === 'kontraktor' ? 'Kontraktor Utama Proyek' : 'Tukang Konstruksi Unit');
        $this->showAssignModal = true;
    }

    public function updatedAssignProjectId(): void
    {
        $this->assignUnitId = null;
    }

    public function saveAssignment(): void
    {
        $this->validate([
            'assignWorkerId' => 'required|exists:workers,id',
            'assignProjectId' => 'required|exists:projects,id',
            'assignUnitId' => 'nullable|exists:units,id',
            'assignedRole' => 'nullable|string|max:255',
        ]);

        $user = auth()->user();
        if ($user && $user->isPengawasProject() && !$user->canAccessProject((int) $this->assignProjectId)) {
            $err = 'Akses ditolak. Anda hanya dapat menugaskan pekerja pada proyek pengawasan Anda.';
            session()->flash('error', $err);
            $this->dispatch('notify', ['type' => 'error', 'title' => 'Akses Ditolak', 'message' => $err]);
            return;
        }

        if ($this->assignUnitId) {
            $unitBelongsToProject = \App\Models\Unit::where('id', $this->assignUnitId)
                ->where('project_id', $this->assignProjectId)
                ->exists();
            if (!$unitBelongsToProject) {
                $err = 'Unit yang dipilih tidak berada pada proyek yang dipilih.';
                session()->flash('error', $err);
                $this->dispatch('notify', ['type' => 'error', 'title' => 'Gagal!', 'message' => $err]);
                return;
            }
        }

        $worker = Worker::findOrFail($this->assignWorkerId);

        \App\Models\WorkerAssignment::create([
            'worker_id' => $this->assignWorkerId,
            'project_id' => $this->assignProjectId,
            'unit_id' => $this->assignUnitId,
            'assigned_role' => $this->assignedRole,
            'start_date' => now()->toDateString(),
            'status' => 'active',
        ]);

        \App\Services\ActivityLogger::log('WORKER_ASSIGNED', "Pekerja {$worker->name} ({$worker->type}) ditugaskan sebagai {$this->assignedRole}.");

        $msg = 'Penugasan pekerja berhasil disimpan.';
        session()->flash('success', $msg);
        $this->dispatch('notify', ['type' => 'success', 'title' => 'Berhasil!', 'message' => $msg]);
        $this->showAssignModal = false;
    }

    public function delete(Worker $worker): void
    {
        $user = auth()->user();
        if (!$user || !$user->isAdminOrFounder()) {
            $err = 'Hanya Founder & Admin yang berhak menghapus data pekerja.';
            session()->flash('error', $err);
            $this->dispatch('notify', ['type' => 'error', 'title' => 'Gagal!', 'message' => $err]);
            return;
        }

        $hasHistory = \App\Models\WorkerUnitPayroll::where('worker_id', $worker->id)->exists()
            || \App\Models\WeeklyMaterialPurchase::where('worker_id', $worker->id)->exists();

        if ($hasHistory) {
            $err = "Pekerja {$worker->name} memiliki histori kontrak upah / belanja material. Ubah status menjadi Nonaktif agar jejak audit tetap utuh.";
            session()->flash('error', $err);
            $this->dispatch('notify', ['type' => 'error', 'title' => 'Tidak Dapat Dihapus', 'message' => $err]);
            return;
        }

        $workerName = $worker->name;
        $workerType = $worker->type;
        $worker->delete();

        \App\Services\ActivityLogger::log('WORKER_DELETED', "Data pekerja {$workerName} ({$workerType}) telah dihapus oleh {$user->name}.");
        $msg = "Data pekerja {$workerName} berhasil dihapus.";
        session()->flash('success', $msg);
        $this->dispatch('notify', ['type' => 'success', 'title' => 'Berhasil!', 'message' => $msg]);
    }

    public function render()
    {
        $user = auth()->user();
        $isPengawas = $user && $user->isPengawasProject();
        $assignedProjectIds = $isPengawas ? $user->assignedProjectIds() : [];

        $query = Worker::query()
            ->with(['activeAssignments.project', 'activeAssignments.unit'])
            ->withCount(['assignments']);

        if ($isPengawas) {
            $query->where(function ($q) use ($assignedProjectIds) {
                $q->whereHas('activeAssignments', function ($aq) use ($assignedProjectIds) {
                    $aq->whereIn('project_id', $assignedProjectIds);
                })->orWhereDoesntHave('activeAssignments');
            });
        }

        if (!empty($this->search)) {
            $query->where(function ($q) {
                $q->where('name', 'like', '%' . $this->search . '%')
                  ->orWhere('phone', 'like', '%' . $this->search . '%')
                  ->orWhere('specialty', 'like', '%' . $this->search . '%');
            });
        }

        if (!empty($this->typeFilter)) {
            $query->where('type', $this->typeFilter);
        }

        if (!empty($this->statusFilter)) {
            $query->where('status', $this->statusFilter);
        }

        $workers = $query->orderBy('name')->paginate(10);

        $workerStatsQuery = Worker::query();
        if ($isPengawas) {
            $workerStatsQuery->where(function ($q) use ($assignedProjectIds) {
                $q->whereHas('activeAssignments', function ($aq) use ($assignedProjectIds) {
                    $aq->whereIn('project_id', $assignedProjectIds);
                })->orWhereDoesntHave('activeAssignments');
            });
        }
        $workerStats = $workerStatsQuery
            ->selectRaw("
                SUM(CASE WHEN type IN ('mandor', 'kontraktor') THEN 1 ELSE 0 END) as mandor_kontraktor_count,
                SUM(CASE WHEN type = 'tukang' THEN 1 ELSE 0 END) as tukang_count
            ")
            ->first();
        $mandorKontraktorCount = (int) ($workerStats->mandor_kontraktor_count ?? 0);
        $tukangCount = (int) ($workerStats->tukang_count ?? 0);

        $projects = $this->showAssignModal
            ? ($isPengawas
                ? \App\Models\Project::whereIn('id', $assignedProjectIds)->orderBy('name')->get(['id', 'name'])
                : \App\Models\Project::orderBy('name')->get(['id', 'name']))
            : collect();
        $availableUnits = ($this->showAssignModal && $this->assignProjectId && (!$isPengawas || $user->canAccessProject((int) $this->assignProjectId)))
            ? \App\Models\Unit::where('project_id', $this->assignProjectId)->orderBy('code')->get(['id', 'code', 'project_id'])
            : collect();

        return view('livewire.workers.index', [
            'workers' => $workers,
            'mandorKontraktorCount' => $mandorKontraktorCount,
            'tukangCount' => $tukangCount,
            'projects' => $projects,
            'availableUnits' => $availableUnits,
            'showModal' => $this->showModal,
            'showAssignModal' => $this->showAssignModal,
        ])->layout('components.layouts.app', ['title' => 'Manajemen Pekerja Lapangan (Mandor, Tukang & Kontraktor)']);
    }
}

