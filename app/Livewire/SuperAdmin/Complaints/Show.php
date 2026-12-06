<?php

namespace App\Livewire\SuperAdmin\Complaints;

use App\Enums\ComplaintCategory;
use App\Enums\ComplaintStatus;
use App\Models\ActivityLog;
use App\Models\Complaint;
use App\Services\ActivityLogger;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Validasi Pengaduan')]
class Show extends Component
{
    public Complaint $complaint;

    public string $catatan = '';

    public function mount(Complaint $complaint): void
    {
        abort_unless(auth()->user()?->isSuperadmin(), 403);

        $this->complaint = $complaint->load(['attachments', 'updates.user', 'user', 'petugas']);
    }

    public function validasi(): void
    {
        if (! $this->canValidate()) {
            $this->addError('catatan', 'Pengaduan ini tidak berada pada tahap menunggu validasi.');

            return;
        }

        $validated = $this->validate([
            'catatan' => ['nullable', 'string', 'max:3000'],
        ]);

        DB::transaction(function () use ($validated): void {
            $this->complaint->update(['status' => ComplaintStatus::Selesai]);

            $this->complaint->updates()->create([
                'user_id' => auth()->id(),
                'status' => ComplaintStatus::Selesai,
                'message' => filled($validated['catatan'])
                    ? $validated['catatan']
                    : 'Penyelesaian pengaduan telah divalidasi oleh superadmin.',
            ]);
        });

        ActivityLogger::log(
            action: ActivityLog::ACTION_COMPLAINT_VALIDATED,
            description: 'Superadmin menyetujui penyelesaian pengaduan '.$this->complaint->ticket_number.'.',
            subject: $this->complaint,
        );

        $this->complaint->refresh()->load(['attachments', 'updates.user', 'user', 'petugas']);
        $this->catatan = '';

        Flux::toast(variant: 'success', text: 'Pengaduan telah divalidasi dan dinyatakan selesai.');
    }

    public function kembalikan(): void
    {
        if (! $this->canValidate()) {
            $this->addError('catatan', 'Pengaduan ini tidak berada pada tahap menunggu validasi.');

            return;
        }

        $validated = $this->validate([
            'catatan' => ['required', 'string', 'min:10', 'max:3000'],
        ]);

        DB::transaction(function () use ($validated): void {
            $this->complaint->update(['status' => ComplaintStatus::Diproses]);

            $this->complaint->updates()->create([
                'user_id' => auth()->id(),
                'status' => ComplaintStatus::Diproses,
                'message' => 'Hasil pengerjaan dikembalikan untuk revisi: '.$validated['catatan'],
            ]);
        });

        ActivityLogger::log(
            action: ActivityLog::ACTION_COMPLAINT_RETURNED,
            description: 'Superadmin mengembalikan pengaduan '.$this->complaint->ticket_number.' untuk revisi.',
            subject: $this->complaint,
        );

        $this->complaint->refresh()->load(['attachments', 'updates.user', 'user', 'petugas']);
        $this->catatan = '';

        Flux::toast(variant: 'success', text: 'Pengaduan dikembalikan ke admin untuk revisi.');
    }

    public function render(): View
    {
        return view('livewire.superadmin.complaints.show', [
            'categories' => ComplaintCategory::options(),
            'canValidate' => $this->canValidate(),
        ]);
    }

    private function canValidate(): bool
    {
        return $this->complaint->status === ComplaintStatus::MenungguValidasi;
    }
}
