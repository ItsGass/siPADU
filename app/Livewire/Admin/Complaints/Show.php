<?php

namespace App\Livewire\Admin\Complaints;

use App\Enums\ComplaintCategory;
use App\Enums\ComplaintPriority;
use App\Enums\ComplaintStatus;
use App\Models\ActivityLog;
use App\Models\Complaint;
use App\Services\ActivityLogger;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('Detail Pengaduan')]
class Show extends Component
{
    use WithFileUploads;

    public Complaint $complaint;

    public string $status = '';

    public string $priority = '';

    public string $message = '';

    public string $catatan = '';

    public ?TemporaryUploadedFile $proof = null;

    public function mount(Complaint $complaint): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $this->complaint = $complaint->load(['attachments', 'updates.user', 'user', 'petugas']);
        $this->status = $complaint->status->value;
        $this->priority = $complaint->priority->value;
        $this->catatan = (string) ($complaint->catatan_petugas ?? '');
    }

    public function update(): void
    {
        $validated = $this->validate([
            'status' => ['required', Rule::in($this->allowedStatusValues())],
            'priority' => ['required', Rule::enum(ComplaintPriority::class)],
            'message' => ['nullable', 'string', 'max:3000'],
        ]);

        $statusChanged = $this->complaint->status->value !== $validated['status'];
        $priorityChanged = $this->complaint->priority->value !== $validated['priority'];
        $hasMessage = filled($validated['message']);

        if (! $statusChanged && ! $priorityChanged && ! $hasMessage) {
            $this->addError('message', 'Ubah status, prioritas, atau tulis tanggapan terlebih dahulu.');

            return;
        }

        $this->complaint->update([
            'status' => $validated['status'],
            'priority' => $validated['priority'],
        ]);

        if ($statusChanged || $hasMessage) {
            $this->complaint->updates()->create([
                'user_id' => auth()->id(),
                'status' => $validated['status'],
                'message' => $validated['message'] ?: null,
            ]);
        }

        ActivityLogger::log(
            action: ActivityLog::ACTION_COMPLAINT_UPDATED,
            description: 'Admin memperbarui pengaduan '.$this->complaint->ticket_number.' (status: '.$this->complaint->status->label().').',
            subject: $this->complaint,
            properties: [
                'status' => $this->complaint->status->value,
                'priority' => $this->complaint->priority->value,
            ],
        );

        $this->complaint->refresh()->load(['attachments', 'updates.user', 'user', 'petugas']);
        $this->status = $this->complaint->status->value;
        $this->priority = $this->complaint->priority->value;
        $this->message = '';

        Flux::toast(variant: 'success', text: 'Pengaduan berhasil diperbarui.');
    }

    public function updatedProof(): void
    {
        $this->validateOnly('proof', [
            'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);
    }

    public function simpanProgres(): void
    {
        if (! $this->canWork()) {
            $this->addError('catatan', 'Pengaduan ini sudah tidak dapat diperbarui.');

            return;
        }

        $validated = $this->validate([
            'catatan' => ['required', 'string', 'min:10', 'max:5000'],
        ]);

        DB::transaction(function () use ($validated): void {
            $this->complaint->update([
                'catatan_petugas' => $validated['catatan'],
                'petugas_id' => auth()->id(),
                'status' => ComplaintStatus::Diproses,
            ]);

            $this->complaint->updates()->create([
                'user_id' => auth()->id(),
                'status' => ComplaintStatus::Diproses,
                'message' => $validated['catatan'],
            ]);
        });

        ActivityLogger::log(
            action: ActivityLog::ACTION_COMPLAINT_PROGRESS,
            description: 'Admin menyimpan progres penanganan pengaduan '.$this->complaint->ticket_number.'.',
            subject: $this->complaint,
        );

        $this->complaint->refresh()->load(['attachments', 'updates.user', 'user', 'petugas']);
        $this->status = $this->complaint->status->value;

        Flux::toast(variant: 'success', text: 'Progres pengerjaan berhasil disimpan.');
    }

    public function ajukanValidasi(): void
    {
        if (! $this->canWork()) {
            $this->addError('catatan', 'Pengaduan ini sudah tidak dapat diajukan untuk validasi.');

            return;
        }

        $validated = $this->validate([
            'catatan' => ['required', 'string', 'min:10', 'max:5000'],
            'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);

        DB::transaction(function () use ($validated): void {
            $path = $this->complaint->bukti_selesai;

            if ($this->proof !== null) {
                $path = $this->proof->store('complaints/'.$this->complaint->id.'/selesai', 'local');
            }

            $this->complaint->update([
                'catatan_petugas' => $validated['catatan'],
                'bukti_selesai' => $path,
                'petugas_id' => auth()->id(),
                'status' => ComplaintStatus::MenungguValidasi,
            ]);

            $this->complaint->updates()->create([
                'user_id' => auth()->id(),
                'status' => ComplaintStatus::MenungguValidasi,
                'message' => $validated['catatan'],
            ]);
        });

        ActivityLogger::log(
            action: ActivityLog::ACTION_COMPLAINT_SUBMITTED,
            description: 'Admin mengajukan validasi pengaduan '.$this->complaint->ticket_number.' kepada superadmin.',
            subject: $this->complaint,
        );

        $this->proof = null;
        $this->complaint->refresh()->load(['attachments', 'updates.user', 'user', 'petugas']);
        $this->status = $this->complaint->status->value;

        Flux::toast(variant: 'success', text: 'Hasil pengerjaan dikirim. Menunggu validasi superadmin.');
    }

    /**
     * Admin tidak boleh mengubah pengaduan yang sudah menunggu validasi atau
     * selesai, kecuali menambahkan tanggapan tanpa mengubah status.
     *
     * @return array<int, string>
     */
    private function allowedStatusValues(): array
    {
        $current = $this->complaint->status->value;

        if (in_array($current, [ComplaintStatus::MenungguValidasi->value, ComplaintStatus::Selesai->value], true)) {
            return [$current];
        }

        return array_values(array_unique([
            ComplaintStatus::Baru->value,
            ComplaintStatus::Diverifikasi->value,
            ComplaintStatus::Diproses->value,
            ComplaintStatus::Ditolak->value,
            $current,
        ]));
    }

    private function canWork(): bool
    {
        return in_array($this->complaint->status, [
            ComplaintStatus::Diverifikasi,
            ComplaintStatus::Diproses,
        ], true);
    }

    public function render(): View
    {
        return view('livewire.admin.complaints.show', [
            'statuses' => collect($this->allowedStatusValues())
                ->mapWithKeys(fn (string $value) => [$value => ComplaintStatus::from($value)->label()])
                ->all(),
            'priorities' => ComplaintPriority::options(),
            'categories' => ComplaintCategory::options(),
            'statusCases' => ComplaintStatus::cases(),
            'canWork' => $this->canWork(),
        ]);
    }
}
