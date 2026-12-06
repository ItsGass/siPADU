<?php

namespace App\Http\Controllers;

use App\Enums\ComplaintStatus;
use App\Models\Complaint;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class ComplaintExportController extends Controller
{
    /**
     * Unduh rekapitulasi pengaduan sebagai PDF.
     */
    public function __invoke(Request $request): Response
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(ComplaintStatus::class)],
            'bidang' => ['nullable', 'string', 'max:100'],
            'petugas_id' => ['nullable', 'integer', 'exists:users,id'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $complaints = $this->filteredQuery($filters)
            ->with(['user', 'petugas'])
            ->latest()
            ->get();

        $pdf = Pdf::loadView('complaints.report-pdf', [
            'complaints' => $complaints,
            'filters' => $filters,
            'statusCounts' => $complaints->countBy(fn (Complaint $complaint) => $complaint->status->value),
            'generatedAt' => now(),
        ])->setPaper('a4', 'landscape');

        return $pdf->download('laporan-sipadu-'.now()->format('Ymd-His').'.pdf');
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Complaint>
     */
    private function filteredQuery(array $filters): Builder
    {
        return Complaint::query()
            ->when(
                filled($filters['status'] ?? null) && ComplaintStatus::tryFrom((string) $filters['status']) !== null,
                fn (Builder $query) => $query->where('status', $filters['status']),
            )
            ->when(
                filled($filters['bidang'] ?? null),
                fn (Builder $query) => $query->whereHas(
                    'petugas',
                    fn (Builder $query) => $query->where('bidang', $filters['bidang']),
                ),
            )
            ->when(
                filled($filters['petugas_id'] ?? null),
                fn (Builder $query) => $query->where('petugas_id', $filters['petugas_id']),
            )
            ->when(
                filled($filters['from'] ?? null),
                fn (Builder $query) => $query->whereDate('created_at', '>=', $filters['from']),
            )
            ->when(
                filled($filters['to'] ?? null),
                fn (Builder $query) => $query->whereDate('created_at', '<=', $filters['to']),
            );
    }
}
