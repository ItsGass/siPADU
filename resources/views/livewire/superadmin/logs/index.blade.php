<div class="mx-auto w-full max-w-7xl space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-navy-900 px-3 py-1 text-[10px] font-bold uppercase tracking-[0.14em] text-gold-400">
                    <flux:icon.shield-check class="size-3" /> Panel Super Admin
                </span>
                <span class="text-xs text-navy-400">{{ $logs->total() }} aktivitas</span>
            </div>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-navy-950 sm:text-3xl">Log Aktivitas</h1>
            <p class="mt-1 text-sm text-navy-500">Pantau aktivitas login, pengaduan, saran, validasi, dan pengelolaan akun dari seluruh peran.</p>
        </div>

        <flux:button :href="route('superadmin.dashboard')" variant="outline" icon="arrow-left" wire:navigate>Dashboard</flux:button>
    </div>

    <div class="rounded-2xl border border-navy-100 bg-white p-4 shadow-sm sm:p-5">
        <div class="grid gap-3 lg:grid-cols-3 xl:grid-cols-6 xl:items-end">
            <flux:input
                wire:model.live.debounce.300ms="search"
                label="Cari"
                placeholder="Nama pengguna atau deskripsi..."
                icon="magnifying-glass"
            />

            <flux:select wire:model.live="role" label="Role">
                <flux:select.option value="">Semua role</flux:select.option>
                @foreach ($roles as $value => $label)
                    <flux:select.option :value="$value">{{ $label }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:select wire:model.live="action" label="Aksi">
                <flux:select.option value="">Semua aksi</flux:select.option>
                @foreach ($actions as $value => $label)
                    <flux:select.option :value="$value">{{ $label }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:input wire:model.live="from" type="date" label="Dari tanggal" />
            <flux:input wire:model.live="to" type="date" label="Sampai tanggal" />

            <flux:button wire:click="resetFilters" variant="ghost" icon="arrow-path" class="justify-center">Reset</flux:button>
        </div>
    </div>

    <div class="rounded-2xl border border-navy-100 bg-white p-4 shadow-sm sm:p-6">
        @if ($logs->isEmpty())
            <div class="py-14 text-center">
                <span class="mx-auto inline-flex size-14 items-center justify-center rounded-2xl bg-navy-50 text-navy-300">
                    <flux:icon.clock class="size-7" />
                </span>
                <h2 class="mt-4 text-sm font-semibold text-navy-950">Belum ada aktivitas</h2>
                <p class="mt-1 text-sm text-navy-500">Aktivitas pengguna akan tampil di sini.</p>
            </div>
        @else
            <flux:table :paginate="$logs">
                <flux:table.columns>
                    <flux:table.column>Waktu</flux:table.column>
                    <flux:table.column>Pengguna</flux:table.column>
                    <flux:table.column>Role</flux:table.column>
                    <flux:table.column>Aksi</flux:table.column>
                    <flux:table.column>Deskripsi</flux:table.column>
                    <flux:table.column>IP</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach ($logs as $log)
                        <flux:table.row :key="$log->id">
                            <flux:table.cell class="whitespace-nowrap">
                                <span class="text-xs text-navy-500">{{ $log->created_at->translatedFormat('d M Y, H.i') }}</span>
                            </flux:table.cell>

                            <flux:table.cell>
                                <p class="text-sm font-medium text-navy-900">{{ $log->actor_name }}</p>
                            </flux:table.cell>

                            <flux:table.cell>
                                <flux:badge :color="$log->actorRoleColor()" size="sm">{{ $log->actorRoleLabel() }}</flux:badge>
                            </flux:table.cell>

                            <flux:table.cell>
                                <flux:badge :color="$log->actionColor()" size="sm">{{ $log->actionLabel() }}</flux:badge>
                            </flux:table.cell>

                            <flux:table.cell class="max-w-[28rem] whitespace-normal">
                                <p class="text-xs leading-5 text-navy-600">{{ $log->description }}</p>
                            </flux:table.cell>

                            <flux:table.cell class="whitespace-nowrap">
                                <span class="font-mono text-[11px] text-navy-400">{{ $log->ip_address ?: '-' }}</span>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        @endif
    </div>
</div>
