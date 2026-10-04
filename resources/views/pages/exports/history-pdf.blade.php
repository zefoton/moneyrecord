<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Transaksi</title>
    <style>
        @page { margin: 26px 20px 34px; }
        * { box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9.5px; color: #111827; line-height: 1.45;
        }
        h1 { font-size: 16px; margin: 0 0 2px; }
        .muted { color: #6b7280; }

        .header { border-bottom: 2px solid #4f46e5; padding-bottom: 10px; margin-bottom: 16px; }
        .header-row { display: table; width: 100%; }
        .header-left  { display: table-cell; width: 60%; }
        .header-right { display: table-cell; text-align: right; vertical-align: bottom; }

        .summary { display: table; width: 100%; margin-bottom: 18px; }
        .summary-cell {
            display: table-cell; width: 33.33%;
            padding: 9px 10px; border: 1px solid #e5e7eb; background: #f9fafb;
        }
        .summary-label { font-size: 7.5px; text-transform: uppercase; color: #6b7280; letter-spacing: .05em; }
        .summary-value { font-size: 12px; font-weight: bold; margin-top: 3px; }

        h2 { font-size: 10px; margin: 16px 0 7px; text-transform: uppercase; letter-spacing: .06em; color: #4f46e5; }

        table { width: 100%; border-collapse: collapse; }
        thead th {
            background: #f3f4f6; text-align: left; padding: 6px 7px;
            font-size: 7.5px; text-transform: uppercase; letter-spacing: .04em;
            color: #6b7280; border-bottom: 1px solid #d1d5db;
        }
        tbody td { padding: 5px 7px; border-bottom: 1px solid #f3f4f6; vertical-align: top; }
        tbody tr:nth-child(even) { background: #fcfcfd; }
        .num { text-align: right; white-space: nowrap; }
        .income  { color: #059669; font-weight: bold; }
        .expense { color: #dc2626; font-weight: bold; }
        .muted-cell { color: #9ca3af; }

        .empty { padding: 24px; text-align: center; color: #9ca3af; border: 1px dashed #d1d5db; }

        .footer {
            position: fixed; bottom: -14px; left: 0; right: 0;
            border-top: 1px solid #e5e7eb; padding-top: 6px;
            font-size: 7.5px; color: #9ca3af;
            display: table; width: 100%;
        }
        .footer span { display: table-cell; }
        .footer .right { text-align: right; }
    </style>
</head>
<body>

<header class="header">
    <div class="header-row">
        <div class="header-left">
            <h1>Laporan Transaksi</h1>
            <div class="muted">
                {{ \App\Support\Tanggal::panjang($from) }} &mdash; {{ \App\Support\Tanggal::panjang($to) }}
            </div>
            <div class="muted" style="margin-top:3px">
                {{ $user->nama_lengkap }} ({{ $user->username }})
            </div>
        </div>
        <div class="header-right">
            <div style="font-size:13px;font-weight:bold;color:#4f46e5">Money Record</div>
            <div class="muted">Dicetak {{ now()->translatedFormat('d M Y H:i') }}</div>
        </div>
    </div>
</header>

<div class="summary">
    <div class="summary-cell">
        <div class="summary-label">Total Pemasukan</div>
        <div class="summary-value income">{{ \App\Support\Money::rupiah($income) }}</div>
    </div>
    <div class="summary-cell">
        <div class="summary-label">Total Pengeluaran</div>
        <div class="summary-value expense">{{ \App\Support\Money::rupiah($expense) }}</div>
    </div>
    <div class="summary-cell">
        <div class="summary-label">Selisih</div>
        <div class="summary-value {{ $income - $expense >= 0 ? 'income' : 'expense' }}">
            {{ \App\Support\Money::rupiah($income - $expense) }}
        </div>
    </div>
</div>

@if ($rows->isEmpty())
    <div class="empty">Tidak ada transaksi pada periode ini.</div>
@else
    <h2>Rincian Transaksi ({{ $rows->count() }})</h2>
    <table>
        <thead>
            <tr>
                <th style="width:11%">Tanggal</th>
                <th style="width:11%">Jenis</th>
                <th style="width:22%">Kategori</th>
                <th style="width:20%">Aset</th>
                <th style="width:26%">Keterangan</th>
                <th style="width:10%; text-align:right">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $trx)
                <tr>
                    <td>{{ $trx->date?->format('d/m/Y') }}</td>
                    <td>
                        @if ($trx->isTransfer())
                            <span class="muted-cell">Transfer</span>
                        @else
                            <span class="{{ $trx->type === 'income' ? 'income' : 'expense' }}">
                                {{ $trx->type === 'income' ? 'Masuk' : 'Keluar' }}
                            </span>
                        @endif
                    </td>
                    <td>{{ $trx->category?->name ?? '—' }}</td>
                    <td>
                        {{ $trx->asset?->name ?? '—' }}
                        @if ($trx->isTransfer())
                            <br><span class="muted-cell">&rarr; {{ $trx->toAsset?->name }}</span>
                        @endif
                    </td>
                    <td class="muted-cell">{{ \Illuminate\Support\Str::limit($trx->description ?? '—', 40) }}</td>
                    <td class="num {{ $trx->isTransfer() ? 'muted-cell' : ($trx->type === 'income' ? 'income' : 'expense') }}">
                        {{ !$trx->isTransfer() ? ($trx->type === 'income' ? '+' : '-') : '' }}{{ \App\Support\Money::rupiah($trx->amount) }}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

<footer class="footer">
    <span>Money Record &mdash; pencatat keuangan pribadi</span>
    <span class="right">{{ $rows->count() }} transaksi</span>
</footer>

</body>
</html>
