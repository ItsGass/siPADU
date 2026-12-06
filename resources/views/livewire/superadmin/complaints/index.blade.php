<div class="mx-auto w-full max-w-7xl space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-navy-900 px-3 py-1 text-[10px] font-bold uppercase tracking-[0.14em] text-gold-400">
                    <flux:icon.shield-check class="size-3" /> Panel Super Admin
                </span>
                <span class="text-xs text-navy-400">{{ $complaints->total() }} pengaduan</span>
            </div>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-navy-950 sm:text-3xl">Rekap &amp; Validasi Pengaduan</h1>
            <p class="mt-1 text-sm text-navy-500">Pantau seluruh pengaduan berdasarkan status, bidang, admin, dan periode.</p>
        </div>

        <div class="flex flex-wrap gap-2">
            @php
                $exportQuery = array_filter([
                    'status' => $status,
                    'bidang' => $bidang,
                    'petugas_id' => $petugasId,
                    'from' => $from,
                    'to' => $to,
                ], fn ($value) => filled($value));
            @endphp
            <flux:button :href="route('superadmin.complaints.export', $exportQuery)" variant="primary" icon="arrow-down-tray">Export PDF</flux:button>
            <flux:button :href="route('superadmin.dashboard')" variant="outline" icon="arrow-left" wire:navigate>Dashboard</flux:button>
        </div>
    </div>

    <div class="rounded-2xl border border-navy-100 bg-white p-4 shadow-sm sm:p-5">
        <div class="grid gap-3 lg:grid-cols-3 xl:grid-cols-6">
            <flux:input
                wire:model.live.debounce.300ms="search"
                label="Cari"
                placeholder="Tiket, judul, pelapor, admin..."
                icon="magnifying-glass"
            />

            <flux:select wire:model.live="status" label="Status">
                <flux:select.option value="">Semua status</flux:select.option>
                @foreach ($statuses as $value => $label)
                    <flux:select.option :value="$value">{{ $label }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:select wire:model.live="bidang" label="Bidang">
                <flux:select.option value="">Semua bidang</flux:select.option>
                @foreach ($bidangOptions as $option)
                    <flux:select.option :value="$option">{{ $option }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:select wire:model.live="petugasId" label="Admin">
                <flux:select.option value="">Semua admin</flux:select.option>
                @foreach ($petugasOptions as $option)
                    <flux:select.option :value="$option->id">{{ $option->name }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:input wire:model.live="from" type="date" label="Dari tanggal" />
            <flux:input wire:model.live="to" type="date" label="Sampai tanggal" />
        </div>

        <div class="mt-3 flex justify-end">
            <flux:button wire:click="resetFilters" variant="ghost" size="sm" icon="arrow-path">Reset filter</flux:button>
        </div>
    </div>

    <div class="rounded-2xl border border-navy-100 bg-white p-4 shadow-sm sm:p-6">
        @if ($complaints->isEmpty())
            <div class="py-14 text-center">
                <span class="mx-auto inline-flex size-14 items-center justify-center rounded-2xl bg-navy-50 text-navy-300">
                    <flux:icon.clipboard-document-list class="size-7" />
                </span>
                <h2 class="mt-4 text-sm font-semibold text-navy-950">Tidak ada pengaduan ditemukan</h2>
                <p class="mt-1 text-sm text-navy-500">Coba ubah kata kunci atau filter pencarian.</p>
                <flux:button wire:click="resetFilters" variant="outline" size="sm" class="mt-4" icon="arrow-path">Hapus filter</flux:button>
            </div>
        @else
            <flux:table :paginate="$complaints">
                <flux:table.columns>
                    <flux:table.column>Tiket</flux:table.column>
                    <flux:table.column>Pelapor</flux:table.column>
                    <flux:table.column>Pengaduan</flux:table.column>
                    <flux:table.column>Admin</flux:table.column>
                    <flux:table.column>Status</flux:table.column>
                    <flux:table.column>Tanggal</flux:table.column>
                    <flux:table.column align="end">Aksi</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach ($complaints as $complaint)
                        <flux:table.row :key="$complaint->id">
                            <flux:table.cell class="whitespace-nowrap">
                                <span class="font-mono text-xs font-semibold text-navy-700">{{ $complaint->ticket_number }}</span>
                            </flux:table.cell>

                            <flux:table.cell>
                                <div class="min-w-0">
                                    <p class="text-sm font-medium text-navy-900">{{ $complaint->is_anonymous ? 'Anonim' : $complaint->user->name }}</p>
                                    <p class="text-[11px] text-navy-400">{{ $complaint->user->program_studi ?: '-' }}</p>
                                </div>
                            </flux:table.cell>

                            <flux:table.cell class="max-w-[18rem] whitespace-normal">
                                <a href="{{ route('superadmin.complaints.show', $complaint) }}" wire:navigate class="group block">
                                    <p class="line-clamp-1 text-sm font-medium text-navy-900 group-hover:text-navy-600">{{ $complaint->title }}</p>
                                    <p class="mt-0.5 flex items-center gap-1.5 text-[11px] text-navy-400">
                                        <flux:icon :name="$complaint->category->icon()" class="size-3" /> {{ $complaint->category->label() }}
                                    </p>
                                </a>
                            </flux:table.cell>

                            <flux:table.cell>
                                @if ($complaint->petugas)
                                    <div class="min-w-0">
                                        <p class="text-xs font-medium text-navy-800">{{ $complaint->petugas->name }}</p>
                                        <p class="text-[11px] text-navy-400">{{ $complaint->petugas->bidang ?: 'Tanpa bidang' }}</p>
                                    </div>
                                @else
                                    <span class="text-[11px] font-medium text-amber-600">Belum ditangani</span>
                                @endif
                            </flux:table.cell>

                            <flux:table.cell>
                                <x-status-badge :status="$complaint->status" />
                            </flux:table.cell>

                            <flux:table.cell class="whitespace-nowrap">
                                <span class="text-xs text-navy-500">{{ $complaint->created_at->translatedFormat('d M Y') }}</span>
                            </flux:table.cell>

                            <flux:table.cell align="end">
                                <flux:button :href="route('superadmin.complaints.show', $complaint)" variant="ghost" size="sm" icon="eye" wire:navigate>
                                    Detail
                                </flux:button>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        @endif
    </div>
</div>
