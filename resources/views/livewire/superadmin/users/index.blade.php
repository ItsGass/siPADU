<div class="mx-auto w-full max-w-7xl space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-navy-900 px-3 py-1 text-[10px] font-bold uppercase tracking-[0.14em] text-gold-400">
                    <flux:icon.shield-check class="size-3" /> Panel Super Admin
                </span>
                <span class="text-xs text-navy-400">{{ $users->total() }} akun</span>
            </div>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-navy-950 sm:text-3xl">Manajemen Pengguna</h1>
            <p class="mt-1 text-sm text-navy-500">Buat dan kelola akun superadmin, admin, serta mahasiswa / pelapor.</p>
        </div>

        <div class="flex flex-wrap gap-2">
            <flux:button wire:click="openCreate" variant="primary" icon="plus">Tambah Pengguna</flux:button>
            <flux:button :href="route('superadmin.dashboard')" variant="outline" icon="arrow-left" wire:navigate>Dashboard</flux:button>
        </div>
    </div>

    <div class="rounded-2xl border border-navy-100 bg-white p-4 shadow-sm sm:p-5">
        <div class="grid gap-3 sm:grid-cols-[1fr_220px_auto] sm:items-end">
            <flux:input
                wire:model.live.debounce.300ms="search"
                label="Cari"
                placeholder="Nama, email, atau NIM..."
                icon="magnifying-glass"
            />

            <flux:select wire:model.live="role" label="Role">
                <flux:select.option value="">Semua role</flux:select.option>
                @foreach ($roles as $value => $label)
                    <flux:select.option :value="$value">{{ $label }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:button wire:click="resetFilters" variant="ghost" icon="arrow-path" class="justify-center">Reset</flux:button>
        </div>
    </div>

    <div class="rounded-2xl border border-navy-100 bg-white p-4 shadow-sm sm:p-6">
        @if ($users->isEmpty())
            <div class="py-14 text-center">
                <span class="mx-auto inline-flex size-14 items-center justify-center rounded-2xl bg-navy-50 text-navy-300">
                    <flux:icon.users class="size-7" />
                </span>
                <h2 class="mt-4 text-sm font-semibold text-navy-950">Tidak ada pengguna ditemukan</h2>
                <p class="mt-1 text-sm text-navy-500">Coba ubah kata kunci atau tambahkan pengguna baru.</p>
            </div>
        @else
            <flux:table :paginate="$users">
                <flux:table.columns>
                    <flux:table.column>Nama</flux:table.column>
                    <flux:table.column>Role</flux:table.column>
                    <flux:table.column>Identitas</flux:table.column>
                    <flux:table.column>Status</flux:table.column>
                    <flux:table.column align="end">Aksi</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach ($users as $user)
                        @php
                            $tone = match ($user->role) {
                                \App\Models\User::ROLE_SUPERADMIN => 'violet',
                                \App\Models\User::ROLE_ADMIN => 'amber',
                                default => 'blue',
                            };
                        @endphp
                        <flux:table.row :key="$user->id">
                            <flux:table.cell>
                                <div class="flex items-center gap-3">
                                    <flux:avatar :name="$user->name" :initials="$user->initials()" size="sm" />
                                    <div class="min-w-0">
                                        <p class="text-sm font-medium text-navy-900">{{ $user->name }}</p>
                                        <p class="text-[11px] text-navy-400">{{ $user->email }}</p>
                                    </div>
                                </div>
                            </flux:table.cell>

                            <flux:table.cell>
                                <flux:badge :color="$tone" size="sm">{{ $user->roleLabel() }}</flux:badge>
                            </flux:table.cell>

                            <flux:table.cell>
                                @if ($user->isUser())
                                    <p class="text-xs text-navy-700">{{ $user->nim ?: '-' }}</p>
                                    <p class="text-[11px] text-navy-400">{{ $user->program_studi ?: 'Tanpa program studi' }}</p>
                                @else
                                    <p class="text-xs text-navy-700">{{ $user->bidang ?: '-' }}</p>
                                    <p class="text-[11px] text-navy-400">Akun internal</p>
                                @endif
                            </flux:table.cell>

                            <flux:table.cell>
                                @if ($user->email_verified_at)
                                    <flux:badge color="green" size="sm" icon="check-badge">Terverifikasi</flux:badge>
                                @else
                                    <flux:badge color="amber" size="sm" icon="clock">Belum verifikasi</flux:badge>
                                @endif
                            </flux:table.cell>

                            <flux:table.cell align="end">
                                <div class="flex items-center justify-end gap-1">
                                    <flux:button wire:click="openEdit({{ $user->id }})" variant="ghost" size="sm" icon="pencil-square">Edit</flux:button>
                                    @if ($user->id !== auth()->id())
                                        <flux:button
                                            wire:click="delete({{ $user->id }})"
                                            wire:confirm="Hapus akun {{ $user->name }}? Semua pengaduan miliknya juga akan ikut terhapus."
                                            variant="ghost"
                                            size="sm"
                                            icon="trash"
                                            class="text-red-600 hover:text-red-700"
                                        >
                                            Hapus
                                        </flux:button>
                                    @endif
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        @endif
    </div>

    <flux:modal name="user-form" class="max-w-2xl">
        <form wire:submit="save" class="space-y-5">
            <div>
                <flux:heading size="lg">{{ $editingId ? 'Edit Pengguna' : 'Tambah Pengguna' }}</flux:heading>
                <flux:subheading>
                    {{ $editingId ? 'Perbarui data akun dan role pengguna.' : 'Buat akun baru. Pengguna langsung dapat login setelah dibuat.' }}
                </flux:subheading>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="name" label="Nama lengkap" required />
                <flux:input wire:model="email" type="email" label="Email" required />

                <flux:input wire:model="password" type="password" label="Password" :placeholder="$editingId ? 'Kosongkan jika tidak diubah' : 'Minimal 8 karakter'" viewable />
                <flux:input wire:model="password_confirmation" type="password" label="Konfirmasi password" viewable />

                <flux:select wire:model.live="formRole" label="Role" required>
                    @foreach ($roles as $value => $label)
                        <flux:select.option :value="$value">{{ $label }}</flux:select.option>
                    @endforeach
                </flux:select>

                @if ($formRole === \App\Models\User::ROLE_USER)
                    <flux:input wire:model="nim" label="NIM" required />
                    <flux:select wire:model="program_studi" label="Program studi" required>
                        <flux:select.option value="">Pilih program studi</flux:select.option>
                        @foreach ($programs as $value => $label)
                            <flux:select.option :value="$value">{{ $label }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:input wire:model="no_hp" label="No. HP" />
                @else
                    <flux:input wire:model="bidang" label="Bidang / unit" required />
                @endif
            </div>

            <flux:error name="formRole" />

            <div class="flex justify-end gap-2 border-t border-navy-100 pt-4">
                <flux:modal.close>
                    <flux:button variant="filled" type="button">Batal</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary" icon="check" wire:loading.attr="disabled" wire:target="save">
                    {{ $editingId ? 'Simpan Perubahan' : 'Buat Akun' }}
                </flux:button>
            </div>
        </form>
    </flux:modal>
</div>
