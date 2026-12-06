<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekapitulasi Pengaduan SIPADU</title>
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { color: #1e293b; font-size: 9px; margin: 0; }
        .header { border-bottom: 3px solid #0f172a; padding-bottom: 10px; margin-bottom: 14px; }
        .header h1 { font-size: 16px; margin: 0 0 2px; color: #0f172a; }
        .header p { margin: 0; color: #64748b; font-size: 9px; }
        .meta { width: 100%; margin-bottom: 12px; }
        .meta td { vertical-align: top; padding: 2px 0; font-size: 8.5px; color: #475569; }
        .meta .label { color: #94a3b8; width: 80px; }
        .summary { width: 100%; margin-bottom: 14px; border-collapse: collapse; }
        .summary td { border: 1px solid #e2e8f0; padding: 6px 8px; }
        .summary .value { font-size: 13px; font-weight: bold; color: #0f172a; }
        .summary .label { font-size: 7.5px; text-transform: uppercase; color: #64748b; letter-spacing: .05em; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data thead th { background: #0f172a; color: #fff; text-align: left; padding: 6px 5px; font-size: 8px; text-transform: uppercase; letter-spacing: .03em; }
        table.data tbody td { border-bottom: 1px solid #e2e8f0; padding: 5px; vertical-align: top; font-size: 8px; }
        table.data tbody tr:nth-child(even) td { background: #f8fafc; }
        .ticket { font-weight: bold; color: #0f172a; }
        .muted { color: #64748b; font-size: 7.5px; }
        .footer { margin-top: 18px; border-top: 1px solid #e2e8f0; padding-top: 8px; color: #94a3b8; font-size: 7.5px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Rekapitulasi Pengaduan — SIPADU</h1>
        <p>Sistem Pelaporan &amp; Kritik — Universitas Pamulang Kampus Serang</p>
    </div>

    <table class="meta">
        <tr>
            <td class="label">Dicetak</td>
            <td>{{ $generatedAt->locale('id')->translatedFormat('l, d F Y H.i') }} WIB</td>
            <td class="label">Filter status</td>
            <td>{{ filled($filters['status'] ?? null) ? \App\Enums\ComplaintStatus::tryFrom($filters['status'])?->label() : 'Semua status' }}</td>
        </tr>
        <tr>
            <td class="label">Bidang</td>
            <td>{{ filled($filters['bidang'] ?? null) ? $filters['bidang'] : 'Semua bidang' }}</td>
            <td class="label">Periode</td>
            <td>
                @if (filled($filters['from'] ?? null) || filled($filters['to'] ?? null))
                    {{ filled($filters['from'] ?? null) ? \Illuminate\Support\Carbon::parse($filters['from'])->translatedFormat('d M Y') : 'Awal' }}
                    &mdash;
                    {{ filled($filters['to'] ?? null) ? \Illuminate\Support\Carbon::parse($filters['to'])->translatedFormat('d M Y') : 'Sekarang' }}
                @else
                    Semua periode
                @endif
            </td>
        </tr>
    </table>

    <table class="summary">
        <tr>
            <td><div class="value">{{ $complaints->count() }}</div><div class="label">Total laporan</div></td>
            @foreach (\App\Enums\ComplaintStatus::cases() as $status)
                <td>
                    <div class="value">{{ (int) ($statusCounts[$status->value] ?? 0) }}</div>
                    <div class="label">{{ $status->label() }}</div>
                </td>
            @endforeach
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width: 4%;">No</th>
                <th style="width: 11%;">Tiket</th>
                <th style="width: 10%;">Tanggal</th>
                <th style="width: 22%;">Pengaduan</th>
                <th style="width: 11%;">Pelapor</th>
                <th style="width: 11%;">Kategori</th>
                <th style="width: 12%;">Admin</th>
                <th style="width: 10%;">Bidang</th>
                <th style="width: 9%;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($complaints as $complaint)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td class="ticket">{{ $complaint->ticket_number }}</td>
                    <td>{{ $complaint->created_at->translatedFormat('d M Y') }}</td>
                    <td>
                        {{ $complaint->title }}
                        @if ($complaint->location)
                            <div class="muted">{{ $complaint->location }}</div>
                        @endif
                    </td>
                    <td>{{ $complaint->is_anonymous ? 'Anonim' : $complaint->user->name }}</td>
                    <td>{{ $complaint->category->label() }}</td>
                    <td>{{ $complaint->petugas?->name ?: '—' }}</td>
                    <td>{{ $complaint->petugas?->bidang ?: '—' }}</td>
                    <td>{{ $complaint->status->label() }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" style="text-align: center; padding: 20px; color: #64748b;">Tidak ada data pada filter ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Dokumen dihasilkan otomatis oleh SIPADU. Total {{ $complaints->count() }} laporan.
    </div>
</body>
</html>
