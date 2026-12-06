<?php

namespace App\Livewire\SuperAdmin;

use App\Enums\ComplaintStatus;
use App\Models\ActivityLog;
use App\Models\Complaint;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Dashboard Super Admin')]
class Dashboard extends Component
{
    public function mount(): void
    {
        abort_unless(auth()->user()?->isSuperadmin(), 403);
    }

    public function render(): View
    {
        $statusCounts = Complaint::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $stats = [
            'total' => Complaint::query()->count(),
            'baru' => (int) ($statusCounts[ComplaintStatus::Baru->value] ?? 0),
            'diproses' => (int) ($statusCounts[ComplaintStatus::Diproses->value] ?? 0),
            'menunggu_validasi' => (int) ($statusCounts[ComplaintStatus::MenungguValidasi->value] ?? 0),
            'selesai' => (int) ($statusCounts[ComplaintStatus::Selesai->value] ?? 0),
            'ditolak' => (int) ($statusCounts[ComplaintStatus::Ditolak->value] ?? 0),
            'admin' => User::query()->whereIn('role', User::internalRoles())->count(),
            'pelapor' => User::query()->where('role', User::ROLE_USER)->count(),
        ];

        $bidangStats = Complaint::query()
            ->whereNotNull('petugas_id')
            ->with('petugas:id,name,bidang')
            ->get()
            ->groupBy(fn (Complaint $complaint) => $complaint->petugas?->bidang ?: 'Tanpa Bidang')
            ->map(fn ($complaints, string $bidang) => [
                'bidang' => $bidang,
                'total' => $complaints->count(),
                'selesai' => $complaints->where('status', ComplaintStatus::Selesai)->count(),
                'menunggu_validasi' => $complaints->where('status', ComplaintStatus::MenungguValidasi)->count(),
            ])
            ->sortByDesc('total')
            ->values();

        $adminPerformance = User::query()
            ->whereIn('role', User::internalRoles())
            ->withCount([
                'assignedComplaints as total_assigned',
                'assignedComplaints as total_diproses' => fn ($query) => $query->where('status', ComplaintStatus::Diproses),
                'assignedComplaints as total_menunggu' => fn ($query) => $query->where('status', ComplaintStatus::MenungguValidasi),
                'assignedComplaints as total_selesai' => fn ($query) => $query->where('status', ComplaintStatus::Selesai),
            ])
            ->orderBy('name')
            ->get();

        $queue = Complaint::query()
            ->where('status', ComplaintStatus::MenungguValidasi)
            ->with(['user', 'petugas'])
            ->oldest('updated_at')
            ->limit(5)
            ->get();

        $recent = Complaint::query()
            ->with(['user', 'petugas'])
            ->latest()
            ->limit(5)
            ->get();

        $recentLogs = ActivityLog::query()
            ->whereIn('actor_role', [User::ROLE_SUPERADMIN, User::ROLE_ADMIN, User::ROLE_USER])
            ->latest()
            ->limit(10)
            ->get();

        return view('livewire.superadmin.dashboard', [
            'stats' => $stats,
            'bidangStats' => $bidangStats,
            'adminPerformance' => $adminPerformance,
            'queue' => $queue,
            'recent' => $recent,
            'recentLogs' => $recentLogs,
        ]);
    }
}
