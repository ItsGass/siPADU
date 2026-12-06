<?php

namespace App\Livewire\Admin\Logs;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Log Aktivitas Pengguna')]
class Index extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $action = '';

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedAction(): void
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
        $this->reset('search', 'action', 'from', 'to');
        $this->resetPage();
    }

    public function render(): View
    {
        $logs = ActivityLog::query()
            ->where('actor_role', User::ROLE_USER)
            ->when($this->search !== '', function ($query): void {
                $term = '%'.$this->search.'%';

                $query->where(function ($query) use ($term): void {
                    $query->where('actor_name', 'like', $term)
                        ->orWhere('description', 'like', $term);
                });
            })
            ->when($this->action !== '', fn ($query) => $query->where('action', $this->action))
            ->when($this->from !== '', fn ($query) => $query->whereDate('created_at', '>=', $this->from))
            ->when($this->to !== '', fn ($query) => $query->whereDate('created_at', '<=', $this->to))
            ->latest()
            ->paginate(20);

        return view('livewire.admin.logs.index', [
            'logs' => $logs,
            'actions' => ActivityLog::actionOptions(),
        ]);
    }
}
