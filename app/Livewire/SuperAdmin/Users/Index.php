<?php

namespace App\Livewire\SuperAdmin\Users;

use App\Models\ActivityLog;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Support\StudyPrograms;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Manajemen Pengguna')]
class Index extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $role = '';

    public ?int $editingId = null;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $formRole = User::ROLE_USER;

    public string $bidang = '';

    public string $nim = '';

    public string $program_studi = '';

    public string $no_hp = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->isSuperadmin(), 403);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedRole(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'role');
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->formRole = User::ROLE_USER;

        Flux::modal('user-form')->show();
    }

    public function openEdit(int $userId): void
    {
        $user = User::query()->findOrFail($userId);

        $this->resetForm();

        $this->editingId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->formRole = $user->role;
        $this->bidang = (string) ($user->bidang ?? '');
        $this->nim = (string) ($user->nim ?? '');
        $this->program_studi = (string) ($user->program_studi ?? '');
        $this->no_hp = (string) ($user->no_hp ?? '');

        Flux::modal('user-form')->show();
    }

    public function save(): void
    {
        $validated = $this->validate();

        if ($this->editingId !== null) {
            $user = User::query()->findOrFail($this->editingId);

            if (
                $user->isSuperadmin()
                && $validated['formRole'] !== User::ROLE_SUPERADMIN
                && $this->superadminCount() <= 1
            ) {
                $this->addError('formRole', 'Minimal harus ada satu akun superadmin.');

                return;
            }
        }

        $isEditing = $this->editingId !== null;

        DB::transaction(function () use ($validated): void {
            $data = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'role' => $validated['formRole'],
                'bidang' => $validated['bidang'] ?: null,
                'nim' => $validated['nim'] ?: null,
                'program_studi' => $validated['program_studi'] ?: null,
                'no_hp' => $validated['no_hp'] ?: null,
            ];

            if ($this->editingId !== null) {
                $user = User::query()->findOrFail($this->editingId);

                if (filled($this->password)) {
                    $data['password'] = $this->password;
                }

                $user->update($data);

                ActivityLogger::log(
                    action: ActivityLog::ACTION_USER_UPDATED,
                    description: 'Superadmin memperbarui akun '.$user->name.' ('.$user->email.').',
                    subject: $user,
                    properties: ['role' => $user->role],
                );

                return;
            }

            $user = User::query()->create([
                ...$data,
                'password' => $this->password,
            ]);

            $user->forceFill(['email_verified_at' => now()])->save();

            ActivityLogger::log(
                action: ActivityLog::ACTION_USER_CREATED,
                description: 'Superadmin membuat akun '.$user->name.' dengan role '.$user->roleLabel().'.',
                subject: $user,
                properties: ['role' => $user->role],
            );
        });

        $this->resetForm();

        Flux::modal('user-form')->close();
        Flux::toast(variant: 'success', text: $isEditing ? 'Akun berhasil diperbarui.' : 'Akun berhasil dibuat.');
    }

    public function delete(int $userId): void
    {
        $user = User::query()->findOrFail($userId);

        if ($user->id === auth()->id()) {
            Flux::toast(variant: 'danger', text: 'Anda tidak dapat menghapus akun sendiri.');

            return;
        }

        if ($user->isSuperadmin() && $this->superadminCount() <= 1) {
            Flux::toast(variant: 'danger', text: 'Minimal harus ada satu akun superadmin.');

            return;
        }

        ActivityLogger::log(
            action: ActivityLog::ACTION_USER_DELETED,
            description: 'Superadmin menghapus akun '.$user->name.' ('.$user->email.').',
            properties: ['role' => $user->role],
        );

        $user->delete();

        Flux::toast(variant: 'success', text: 'Akun berhasil dihapus.');
    }

    public function closeForm(): void
    {
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->reset(
            'editingId',
            'name',
            'email',
            'password',
            'password_confirmation',
            'bidang',
            'nim',
            'program_studi',
            'no_hp',
        );
        $this->resetErrorBag();
        $this->formRole = User::ROLE_USER;
    }

    private function superadminCount(): int
    {
        return User::query()->where('role', User::ROLE_SUPERADMIN)->count();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        $isEditing = $this->editingId !== null;
        $isUser = $this->formRole === User::ROLE_USER;

        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('users', 'email')->ignore($this->editingId),
            ],
            'password' => $isEditing
                ? ['nullable', 'string', 'min:8', 'confirmed']
                : ['required', 'string', 'min:8', 'confirmed'],
            'formRole' => ['required', Rule::in([User::ROLE_SUPERADMIN, User::ROLE_ADMIN, User::ROLE_USER])],
            'bidang' => [Rule::requiredIf(! $isUser), 'nullable', 'string', 'max:100'],
            'nim' => [
                Rule::requiredIf($isUser),
                'nullable',
                'string',
                'max:30',
                Rule::unique('users', 'nim')->ignore($this->editingId),
            ],
            'program_studi' => [Rule::requiredIf($isUser), 'nullable', 'string', 'max:100'],
            'no_hp' => ['nullable', 'string', 'max:20'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'formRole.required' => 'Pilih role akun terlebih dahulu.',
            'formRole.in' => 'Role akun tidak valid.',
            'bidang.required' => 'Bidang wajib diisi untuk akun internal.',
            'nim.required' => 'NIM wajib diisi untuk akun mahasiswa.',
            'nim.unique' => 'NIM sudah digunakan akun lain.',
            'program_studi.required' => 'Program studi wajib diisi untuk akun mahasiswa.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'email.unique' => 'Email sudah digunakan akun lain.',
        ];
    }

    public function render(): View
    {
        $users = User::query()
            ->when($this->search !== '', function ($query): void {
                $term = '%'.$this->search.'%';

                $query->where(function ($query) use ($term): void {
                    $query->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('nim', 'like', $term);
                });
            })
            ->when($this->role !== '', fn ($query) => $query->where('role', $this->role))
            ->orderBy('role')
            ->orderBy('name')
            ->paginate(12);

        return view('livewire.superadmin.users.index', [
            'users' => $users,
            'roles' => [
                User::ROLE_SUPERADMIN => 'Super Admin / Penanggung Jawab',
                User::ROLE_ADMIN => 'Admin Kampus',
                User::ROLE_USER => 'Mahasiswa / Pelapor',
            ],
            'programs' => StudyPrograms::options(),
        ]);
    }
}
