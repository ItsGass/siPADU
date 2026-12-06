<div class="mx-auto w-full max-w-7xl space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-navy-900 px-3 py-1 text-[10px] font-bold uppercase tracking-[0.14em] text-gold-400">
                    <flux:icon.shield-check class="size-3" />
                    Panel Super Admin
                </span>
                <span class="text-xs text-navy-400">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</span>
            </div>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-navy-950 sm:text-3xl">Dashboard Super Admin</h1>
            <p class="mt-1 text-sm text-navy-500">Validasi akhir, rekap pengaduan, manajemen pengguna, dan log aktivitas admin serta pelapor.</p>
        </div>

        <div class="flex flex-wrap gap-2">
            <flux:button :href="route('superadmin.complaints.export')" variant="primary" icon="arrow-down-tray">Export PDF</flux:button>
            <flux:button :href="route('superadmin.complaints.index')" variant="outline" icon="clipboard-document-list">Rekap &amp; Validasi</flux:button>
            <flux:button :href="route('superadmin.users.index')" variant="outline" icon="users">Manajemen Pengguna</flux:button>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-6">
        @foreach ([
            ['label' => 'Total Pengaduan', 'value' => $stats['total'], 'icon' => 'clipboard-document-list', 'tone' => 'bg-navy-50 text-navy-700'],
            ['label' => 'Baru', 'value' => $stats['baru'], 'icon' => 'inbox-arrow-down', 'tone' => 'bg-blue-50 text-blue-600'],
            ['label' => 'Menunggu Validasi', 'value' => $stats['menunggu_validasi'], 'icon' => 'clock', 'tone' => 'bg-violet-50 text-violet-600'],
            ['label' => 'Selesai', 'value' => $stats['selesai'], 'icon' => 'check-circle', 'tone' => 'bg-green-50 text-green-600'],
            ['label' => 'Akun Admin', 'value' => $stats['admin'], 'icon' => 'wrench-screwdriver', 'tone' => 'bg-amber-50 text-amber-600'],
            ['label' => 'Akun Pelapor', 'value' => $stats['pelapor'], 'icon' => 'users', 'tone' => 'bg-sky-50 text-sky-600'],
        ] as $card)
            <div class="rounded-2xl border border-navy-100 bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-navy-400">{{ $card['label'] }}</p>
                        <p class="mt-2 text-3xl font-bold tracking-tight text-navy-950">{{ $card['value'] }}</p>
                    </div>
                    <span class="inline-flex size-10 items-center justify-center rounded-xl {{ $card['tone'] }}">
                        <flux:icon :name="$card['icon']" class="size-5" />
                    </span>
                </div>
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[1.55fr_0.85fr]">
        <div class="min-w-0 space-y-6">
            <div class="rounded-2xl border border-navy-100 bg-white shadow-sm">
                <div class="flex items-center justify-between border-b border-navy-100 px-5 py-4 sm:px-6">
                    <div>
                        <h2 class="text-base font-semibold text-navy-950">Antrean Validasi</h2>
                        <p class="text-xs text-navy-400">Penyelesaian admin yang menunggu persetujuan Anda</p>
                    </div>
                    <flux:button :href="route('superadmin.complaints.index', ['status' => 'menunggu_validasi'])" variant="ghost" size="sm" icon:trailing="arrow-right">Semua</flux:button>
                </div>

                @if ($queue->isEmpty())
                    <div class="px-6 py-12 text-center text-sm text-navy-500">Tidak ada pengaduan yang menunggu validasi.</div>
                @else
                    <ul class="divide-y divide-navy-50">
                        @foreach ($queue as $complaint)
                            <li>
                                <a href="{{ route('superadmin.complaints.show', $complaint) }}" wire:navigate class="group flex items-start gap-4 px-5 py-4 transition hover:bg-navy-50/50 sm:px-6">
                                    <span class="mt-0.5 inline-flex size-10 shrink-0 items-center justify-center rounded-xl bg-violet-50 text-violet-600">
                                        <flux:icon.clock class="size-5" />
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="min-w-0 truncate text-sm font-semibold text-navy-950 group-hover:text-navy-700">{{ $complaint->title }}</p>
                                            <x-status-badge :status="$complaint->status" />
                                        </div>
                                        <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-navy-400">
                                            <span class="font-mono">{{ $complaint->ticket_number }}</span>
                                            <span>{{ $complaint->petugas?->name ?: 'Tanpa admin' }}</span>
                                            <span>{{ $complaint->updated_at->diffForHumans() }}</span>
                                        </div>
                                    </div>
                                    <flux:icon.chevron-right class="mt-3 size-4 shrink-0 text-navy-300 transition group-hover:translate-x-0.5 group-hover:text-navy-600" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="rounded-2xl border border-navy-100 bg-white shadow-sm">
                <div class="border-b border-navy-100 px-5 py-4 sm:px-6">
                    <h2 class="text-base font-semibold text-navy-950">Kinerja Admin</h2>
                    <p class="text-xs text-navy-400">Rekapitulasi penanganan per akun admin</p>
                </div>

                @if ($adminPerformance->isEmpty())
                    <div class="px-6 py-10 text-center text-sm text-navy-500">Belum ada akun admin.</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-navy-50/60 text-left text-[11px] uppercase tracking-wide text-navy-400">
                                <tr>
                                    <th class="px-5 py-3 font-semibold sm:px-6">Admin</th>
                                    <th class="px-3 py-3 text-center font-semibold">Total</th>
                                    <th class="px-3 py-3 text-center font-semibold">Diproses</th>
                                    <th class="px-3 py-3 text-center font-semibold">Menunggu</th>
                                    <th class="px-3 py-3 text-center font-semibold">Selesai</th>
                                    <th class="px-5 py-3 text-right font-semibold sm:px-6">Penyelesaian</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-navy-50">
                                @foreach ($adminPerformance as $admin)
                                    @php
                                        $rate = $admin->total_assigned > 0
                                            ? round($admin->total_selesai / $admin->total_assigned * 100)
                                            : 0;
                                    @endphp
                                    <tr>
                                        <td class="px-5 py-3 sm:px-6">
                                            <p class="font-medium text-navy-900">{{ $admin->name }}</p>
                                            <p class="text-[11px] text-navy-400">{{ $admin->bidang ?: 'Tanpa bidang' }}</p>
                                        </td>
                                        <td class="px-3 py-3 text-center text-navy-700">{{ $admin->total_assigned }}</td>
                                        <td class="px-3 py-3 text-center text-amber-600">{{ $admin->total_diproses }}</td>
                                        <td class="px-3 py-3 text-center text-violet-600">{{ $admin->total_menunggu }}</td>
                                        <td class="px-3 py-3 text-center text-green-600">{{ $admin->total_selesai }}</td>
                                        <td class="px-5 py-3 text-right sm:px-6">
                                            <span class="text-xs font-semibold text-navy-800">{{ $rate }}%</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <div class="min-w-0 space-y-4">
            <div class="rounded-2xl border border-navy-100 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-navy-950">Log Aktivitas</h2>
                    <flux:button :href="route('superadmin.logs.index')" variant="ghost" size="sm" icon:trailing="arrow-right">Semua</flux:button>
                </div>

                @if ($recentLogs->isEmpty())
                    <p class="mt-4 text-xs text-navy-400">Belum ada aktivitas.</p>
                @else
                    <ul class="mt-4 space-y-3">
                        @foreach ($recentLogs as $log)
                            <li class="rounded-xl border border-navy-100 p-3.5">
                                <div class="flex items-center gap-2">
                                    <flux:badge :color="$log->actionColor()" size="sm">{{ $log->actionLabel() }}</flux:badge>
                                    <flux:badge :color="$log->actorRoleColor()" size="sm">{{ $log->actorRoleLabel() }}</flux:badge>
                                    <span class="ml-auto text-[10px] text-navy-400">{{ $log->created_at->diffForHumans() }}</span>
                                </div>
                                <p class="mt-2 text-xs leading-5 text-navy-600">{{ $log->description }}</p>
                                <p class="mt-1 text-[10px] text-navy-400">{{ $log->actor_name }}</p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="rounded-2xl border border-navy-100 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-navy-950">Rekap per Bidang</h2>
                @if ($bidangStats->isEmpty())
                    <p class="mt-4 text-xs text-navy-400">Belum ada pengaduan yang ditangani.</p>
                @else
                    <ul class="mt-4 space-y-3">
                        @foreach ($bidangStats as $bidang)
                            <li class="rounded-xl border border-navy-100 p-3.5">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-xs font-semibold text-navy-900">{{ $bidang['bidang'] }}</p>
                                    <span class="text-[11px] text-navy-400">{{ $bidang['total'] }} laporan</span>
                                </div>
                                <div class="mt-2 flex items-center gap-3 text-[11px] text-navy-500">
                                    <span class="inline-flex items-center gap-1"><span class="size-1.5 rounded-full bg-violet-500"></span> {{ $bidang['menunggu_validasi'] }} menunggu</span>
                                    <span class="inline-flex items-center gap-1"><span class="size-1.5 rounded-full bg-green-500"></span> {{ $bidang['selesai'] }} selesai</span>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="rounded-2xl bg-navy-900 p-5 text-white">
                <h2 class="flex items-center gap-2 text-sm font-semibold">
                    <flux:icon.clipboard-document-check class="size-4 text-gold-400" />
                    Validasi Akhir
                </h2>
                <p class="mt-2 text-xs leading-6 text-navy-300">
                    Periksa catatan dan bukti penyelesaian admin sebelum menyatakan pengaduan selesai.
                </p>
                <flux:button :href="route('superadmin.complaints.index', ['status' => 'menunggu_validasi'])" variant="outline" size="sm" class="mt-4 w-full">Tinjau antrean</flux:button>
            </div>

            <div class="rounded-2xl border border-navy-100 bg-white p-5">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-navy-950">Pengaduan Terbaru</h2>
                    <flux:button :href="route('superadmin.complaints.index')" variant="ghost" size="sm" icon:trailing="arrow-right">Semua</flux:button>
                </div>
                @if ($recent->isEmpty())
                    <p class="mt-4 text-xs text-navy-400">Belum ada pengaduan.</p>
                @else
                    <ul class="mt-4 space-y-3">
                        @foreach ($recent as $complaint)
                            <li>
                                <a href="{{ route('superadmin.complaints.show', $complaint) }}" wire:navigate class="block rounded-xl border border-navy-100 p-3.5 transition hover:border-navy-200 hover:bg-navy-50/50">
                                    <p class="truncate text-xs font-semibold text-navy-900">{{ $complaint->title }}</p>
                                    <div class="mt-1 flex items-center justify-between gap-2 text-[10px] text-navy-400">
                                        <span class="font-mono">{{ $complaint->ticket_number }}</span>
                                        <span>{{ $complaint->created_at->diffForHumans() }}</span>
                                    </div>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
</div>
