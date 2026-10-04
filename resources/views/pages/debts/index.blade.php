@extends('layouts.app')

@section('title', 'Hutang Piutang')
@section('page-title', 'Hutang Piutang')
@section('page-subtitle', 'Uang yang dipinjam dan yang dipinjamkan, tersambung ke asetmu')

@section('content')
    {{-- ---------- explain the balance rule once, up top ---------- --}}
    <div class="alert alert-info mb-4">
        <i class="fa-solid fa-circle-info alert-icon" aria-hidden="true"></i>
        <div>
            <strong>Bagaimana ini memengaruhi saldo aset?</strong><br>
            Membuat <strong>piutang</strong> (orang utang ke kamu) <em>mengurangi</em> saldo aset yang dipilih.
            Membuat <strong>hutang</strong> (kamu utang ke orang) <em>menambah</em> saldo aset.
            Saat dibayar, saldo aset kembali <strong>bertambah</strong>.
        </div>
    </div>

    {{-- ---------- summary ---------- --}}
    <div class="stat-grid mb-4">
        <div class="stat" style="--stat-accent: var(--income); --stat-icon-bg: var(--income-bg)">
            <div class="stat-label">
                <span class="stat-icon"><i class="fa-solid fa-hand-holding-dollar" aria-hidden="true"></i></span>
                Total Piutang
            </div>
            <p class="stat-value amount-income">{{ \App\Support\Money::rupiah($totalPiutang) }}</p>
            <p class="stat-meta">Belum tertagih</p>
        </div>

        <div class="stat" style="--stat-accent: var(--expense); --stat-icon-bg: var(--expense-bg)">
            <div class="stat-label">
                <span class="stat-icon"><i class="fa-solid fa-handshake" aria-hidden="true"></i></span>
                Total Hutang
            </div>
            <p class="stat-value amount-expense">{{ \App\Support\Money::rupiah($totalHutang) }}</p>
            <p class="stat-meta">Belum dibayar</p>
        </div>

        <div class="stat" style="--stat-accent: {{ ($totalPiutang - $totalHutang) >= 0 ? 'var(--income)' : 'var(--expense)' }}; --stat-icon-bg: {{ ($totalPiutang - $totalHutang) >= 0 ? 'var(--income-bg)' : 'var(--expense-bg)' }}">
            <div class="stat-label">Posisi Bersih</div>
            <p class="stat-value {{ ($totalPiutang - $totalHutang) >= 0 ? 'amount-income' : 'amount-expense' }}">
                {{ \App\Support\Money::rupiah($totalPiutang - $totalHutang) }}
            </p>
            <p class="stat-meta">Piutang dikurangi hutang</p>
        </div>

        <div class="stat" style="--stat-accent: {{ $jumlahLewat > 0 ? 'var(--expense)' : 'var(--brand-600)' }}; --stat-icon-bg: {{ $jumlahLewat > 0 ? 'var(--expense-bg)' : 'var(--brand-50)' }}">
            <div class="stat-label">
                <span class="stat-icon"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i></span>
                Lewat Jatuh Tempo
            </div>
            <p class="stat-value">{{ $jumlahLewat }}</p>
            <p class="stat-meta">
                @if ($jumlahLewat > 0)
                    <span class="amount-expense">Perlu ditindaklanjuti</span>
                @else
                    <span class="amount-income">Semua tepat waktu</span>
                @endif
            </p>
        </div>
    </div>

    {{-- ---------- filters + add ---------- --}}
    <form method="GET" action="{{ route('debts.index') }}" class="card card-pad mb-4">
        <div class="grid-2">
            <div class="field" style="margin:0">
                <label class="label" for="type">Jenis</label>
                <select id="type" name="type" class="select">
                    <option value="">Semua jenis</option>
                    <option value="piutang" @selected(($filter['type'] ?? '') === 'piutang')>Piutang (orang utang ke kamu)</option>
                    <option value="hutang" @selected(($filter['type'] ?? '') === 'hutang')>Hutang (kamu utang ke orang)</option>
                </select>
            </div>

            <div class="field" style="margin:0">
                <label class="label" for="status">Status</label>
                <select id="status" name="status" class="select">
                    <option value="">Semua status</option>
                    @foreach (['unpaid' => 'Belum bayar', 'partial' => 'Sebagian', 'paid' => 'Lunas', 'cancelled' => 'Dibatalkan'] as $val => $label)
                        <option value="{{ $val }}" @selected(($filter['status'] ?? '') === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="flex gap-2 mt-4 flex-wrap">
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="fa-solid fa-filter" aria-hidden="true"></i> Terapkan
            </button>
            @if (array_filter($filter))
                <a href="{{ route('debts.index') }}" class="btn btn-ghost btn-sm">Reset</a>
            @endif
            <span class="flex-1"></span>
            <a href="{{ route('debts.create', ['type' => 'piutang']) }}" class="btn btn-success btn-sm">
                <i class="fa-solid fa-plus" aria-hidden="true"></i> Piutang Baru
            </a>
            <a href="{{ route('debts.create', ['type' => 'hutang']) }}" class="btn btn-secondary btn-sm">
                <i class="fa-solid fa-plus" aria-hidden="true"></i> Hutang Baru
            </a>
        </div>
    </form>

    {{-- ---------- list ---------- --}}
    <div class="card">
        <div class="card-head">
            <h2 class="font-semibold">{{ $rows->total() }} catatan</h2>
        </div>

        @if ($rows->isEmpty())
            <div class="empty">
                <span class="empty-icon"><i class="fa-solid fa-handshake" aria-hidden="true"></i></span>
                <p class="empty-title">Belum ada hutang piutang</p>
                <p class="empty-text">
                    Catat uang yang kamu pinjamkan atau dipinjamkan. Saldo asetmu akan otomatis menyesuaikan.
                </p>
                <div class="flex gap-2">
                    <a href="{{ route('debts.create', ['type' => 'piutang']) }}" class="btn btn-success btn-sm">Catat Piutang</a>
                    <a href="{{ route('debts.create', ['type' => 'hutang']) }}" class="btn btn-secondary btn-sm">Catat Hutang</a>
                </div>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <caption class="sr-only">Daftar hutang piutang</caption>
                    <thead>
                        <tr>
                            <th scope="col">Jenis</th>
                            <th scope="col">Pihak</th>
                            <th scope="col">Aset</th>
                            <th scope="col">Jatuh Tempo</th>
                            <th scope="col" class="num">Sisa</th>
                            <th scope="col" class="actions">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $debt)
                            <tr>
                                <td>
                                    <span class="badge {{ $debt->type === 'piutang' ? 'badge-income' : 'badge-expense' }}">
                                        {{ $debt->type === 'piutang' ? 'Piutang' : 'Hutang' }}
                                    </span>
                                    @if ($debt->status === 'paid')
                                        <span class="badge badge-neutral">Lunas</span>
                                    @elseif ($debt->status === 'partial')
                                        <span class="badge badge-warning">Sebagian</span>
                                    @elseif ($debt->status === 'cancelled')
                                        <span class="badge badge-neutral">Dibatalkan</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="font-semibold">{{ $debt->name }}</div>
                                    <div class="text-xs text-subtle">
                                        {{ \App\Support\Tanggal::pendek($debt->date) }} · {{ \App\Support\Money::rupiah($debt->amount) }}
                                    </div>
                                </td>
                                <td class="text-sm">{{ $debt->asset?->name ?? '—' }}</td>
                                <td class="text-sm" style="white-space:nowrap">
                                    @if ($debt->due_date)
                                        <span class="{{ $debt->isOverdue() ? 'amount-expense font-semibold' : '' }}">
                                            {{ \App\Support\Tanggal::pendek($debt->due_date) }}
                                        </span>
                                        @if ($debt->isOverdue())
                                            <div class="text-xs amount-expense">Terlambat {{ abs($debt->daysUntilDue()) }} hari</div>
                                        @endif
                                    @else
                                        <span class="text-subtle">—</span>
                                    @endif
                                </td>
                                <td class="num">
                                    <span class="amount">{{ \App\Support\Money::rupiah($debt->remaining()) }}</span>
                                    @if ($debt->paid_amount > 0)
                                        <div class="text-xs text-subtle">{{ $debt->progressPercent() }}% terbayar</div>
                                    @endif
                                </td>
                                <td class="actions">
                                    <a href="{{ route('debts.show', $debt) }}" class="btn btn-ghost btn-icon btn-sm" aria-label="Lihat detail">
                                        <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($rows->hasPages())
                <div class="card-foot">{{ $rows->links() }}</div>
            @endif
        @endif
    </div>
@endsection
