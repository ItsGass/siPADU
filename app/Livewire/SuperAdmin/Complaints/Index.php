<?php

namespace App\Livewire\SuperAdmin\Complaints;

use App\Enums\ComplaintCategory;
use App\Enums\ComplaintStatus;
use App\Models\Complaint;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Rekap & Validasi Pengaduan')]
class Index extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $bidang = '';

    #[Url]
    public string $petugasId = '';

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->isSuperadmin(), 403);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedBidang(): void
    {
        $this->resetPage();
    }

    public function updatedPetugasId(): void
    {
        $this->resetPage();
    }

    public function updatedFrom(): void
    {
        $this->resetPage();
    }

    public function updatedTo(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'status', 'bidang', 'petugasId', 'from', 'to');
        $this->resetPage();
    }

    public function render(): View
    {
        $complaints = Complaint::query()
            ->with(['user', 'petugas'])
            ->withCount('attachments')
            ->when($this->search !== '', function ($query): void {
                $term = '%'.$this->search.'%';

                $query->where(function ($query) use ($term): void {
                    $query->where('ticket_number', 'like', $term)
                        ->orWhere('title', 'like', $term)
                        ->orWhereHas('user', fn ($query) => $query->where('name', 'like', $term))
                        ->orWhereHas('petugas', fn ($query) => $query->where('name', 'like', $term));
                });
            })
            ->when($this->status !== '', fn ($query) => $query->where('status', $this->status))
            ->when($this->bidang !== '', fn ($query) => $query->whereHas(
                'petugas',
                fn ($query) => $query->where('bidang', $this->bidang),
            ))
            ->when($this->petugasId !== '', fn ($query) => $query->where('petugas_id', $this->petugasId))
            ->when($this->from !== '', fn ($query) => $query->whereDate('created_at', '>=', $this->from))
            ->when($this->to !== '', fn ($query) => $query->whereDate('created_at', '<=', $this->to))
            ->latest()
            ->paginate(15);

        return view('livewire.superadmin.complaints.index', [
            'complaints' => $complaints,
            'statuses' => ComplaintStatus::options(),
            'categories' => ComplaintCategory::options(),
            'petugasOptions' => User::query()
                ->whereIn('role', User::internalRoles())
                ->orderBy('name')
                ->get(['id', 'name', 'bidang']),
            'bidangOptions' => User::query()
                ->whereIn('role', User::internalRoles())
                ->whereNotNull('bidang')
                ->distinct()
                ->orderBy('bidang')
                ->pluck('bidang'),
        ]);
    }
}
