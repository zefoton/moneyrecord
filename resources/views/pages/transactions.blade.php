@extends('layouts.app')

@section('title', 'Transaksi')
@section('page-title', 'Transaksi')
@section('page-subtitle', 'Semua catatan pemasukan, pengeluaran, dan transfer')

@section('content')
    {{-- ---------- filter toggle ---------- --}}
    @php $activeFilterCount = count(array_filter($filter)); @endphp
    <div class="flex items-center justify-between gap-3 mb-4 flex-wrap">
        <button type="button" class="btn {{ $activeFilterCount ? 'btn-primary' : 'btn-secondary' }}"
                data-filter-target="#transactions-filters"
                aria-expanded="{{ $activeFilterCount ? 'true' : 'false' }}"
                aria-controls="transactions-filters">
            <i class="fa-solid fa-filter" aria-hidden="true"></i>
            Filter
            @if ($activeFilterCount)
                <span class="badge badge-neutral">{{ $activeFilterCount }}</span>
            @endif
        </button>

        <a href="{{ route('transactions.create') }}" class="btn btn-primary btn-cta">
            <i class="fa-solid fa-plus" aria-hidden="true"></i> Tambah Transaksi
        </a>
    </div>

    {{-- ---------- filters ---------- --}}
    <form method="GET" action="{{ route('transactions.index') }}" class="card card-pad mb-4"
          id="transactions-filters" @if(! $activeFilterCount) hidden @endif>
        <div class="grid-2">
            <div class="field m-0">
                <label class="label" for="q">Cari</label>
                <input type="search" id="q" name="q" class="input" value="{{ $filter['q'] ?? '' }}"
                       placeholder="Keterangan atau catatan…">
            </div>

            <div class="field m-0">
                <label class="label" for="type">Jenis</label>
                <select id="type" name="type" class="select">
                    <option value="">Semua jenis</option>
                    @foreach (['income' => 'Pemasukan', 'expense' => 'Pengeluaran', 'transfer' => 'Transfer'] as $val => $label)
                        <option value="{{ $val }}" @selected(($filter['type'] ?? '') === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="field m-0">
                <label class="label" for="from">Dari tanggal</label>
                <input type="date" id="from" name="from" class="input" value="{{ $filter['from'] ?? '' }}">
            </div>

            <div class="field m-0">
                <label class="label" for="to">Sampai tanggal</label>
                <input type="date" id="to" name="to" class="input" value="{{ $filter['to'] ?? '' }}">
            </div>
        </div>

        <div class="flex gap-2 mt-4 flex-wrap">
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="fa-solid fa-check" aria-hidden="true"></i> Terapkan
            </button>
            @if ($activeFilterCount)
                <a href="{{ route('transactions.index') }}" class="btn btn-ghost btn-sm">Reset filter</a>
            @endif
        </div>
    </form>

    {{-- ---------- table ---------- --}}
    <div class="card">
        <div class="card-head">
            <h2 class="font-semibold">
                @if ($limited)
                    {{ $rows->count() }} transaksi terakhir
                @else
                    {{ $rows->total() }} transaksi
                @endif
            </h2>
        </div>

        @if ($rows->isEmpty())
            <div class="empty">
                <span class="empty-icon"><i class="fa-solid fa-receipt" aria-hidden="true"></i></span>
                <p class="empty-title">Belum ada transaksi</p>
                <p class="empty-text">
                    @if (array_filter($filter))
                        Tidak ada transaksi yang cocok dengan filter ini.
                    @else
                        Catat transaksi pertamamu untuk mulai melihat pola keuanganmu.
                    @endif
                </p>
                <a href="{{ route('transactions.create') }}" class="btn btn-primary btn-sm">Tambah Transaksi</a>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <caption class="sr-only">Daftar transaksi</caption>
                    <thead>
                        <tr>
                            <th scope="col">Tanggal</th>
                            <th scope="col">Kategori</th>
                            <th scope="col">Aset</th>
                            <th scope="col" class="num">Nominal</th>
                            <th scope="col" class="actions">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $trx)
                            <tr>
                                <td class="text-sm nowrap">
                                    {{ \App\Support\Tanggal::pendek($trx->date) }}
                                </td>
                                <td>
                                    @if ($trx->isTransfer())
                                        <span class="badge badge-info">
                                            <i class="fa-solid fa-right-left" aria-hidden="true"></i> Transfer
                                        </span>
                                    @else
                                        <span class="badge {{ $trx->type === 'income' ? 'badge-income' : 'badge-expense' }}">
                                            {{ $trx->type === 'income' ? 'Pemasukan' : 'Pengeluaran' }}
                                        </span>
                                    @endif
                                    <div class="text-sm text-muted truncate max-200">
                                        {{ $trx->category?->name ?? ($trx->description ?? '—') }}
                                    </div>
                                </td>
                                <td class="text-sm">
                                    @if ($trx->isTransfer())
                                        <span class="text-muted">
                                            {{ $trx->asset?->name }} &rarr; {{ $trx->toAsset?->name }}
                                        </span>
                                    @else
                                        {{ $trx->asset?->name ?? '—' }}
                                    @endif
                                </td>
                                <td class="num">
                                    @if ($trx->isTransfer())
                                        <span class="text-muted">
                                            {{ \App\Support\Money::rupiah($trx->amount) }}
                                        </span>
                                    @else
                                        <span class="amount {{ $trx->type === 'income' ? 'amount-income' : 'amount-expense' }}">
                                            {{ $trx->type === 'income' ? '+' : '-' }}{{ \App\Support\Money::rupiah($trx->amount) }}
                                        </span>
                                    @endif
                                </td>
                                <td class="actions">
                                    @if ($trx->image_path)
                                        <a href="{{ asset('storage/' . $trx->image_path) }}" target="_blank"
                                           class="btn btn-ghost btn-icon btn-sm" aria-label="Lihat Struk" title="Lihat Struk / Bukti">
                                            <i class="fa-solid fa-receipt text-brand" aria-hidden="true"></i>
                                        </a>
                                    @endif
                                    <a href="{{ route('transactions.edit', $trx) }}"
                                       class="btn btn-ghost btn-icon btn-sm" aria-label="Edit transaksi">
                                        <i class="fa-solid fa-pen" aria-hidden="true"></i>
                                    </a>
                                    <form class="inline" method="POST" action="{{ route('transactions.destroy', $trx) }}"
                                          data-confirm="Hapus transaksi ini? Saldo aset akan dikembalikan seperti semula."
                                          data-confirm-title="Hapus transaksi"
                                          data-confirm-text="Ya, hapus"
                                          data-confirm-danger="true">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-ghost btn-icon btn-sm text-expense"
                                                aria-label="Hapus transaksi">
                                            <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($limited)
                <div class="card-foot flex items-center justify-between gap-3 flex-wrap">
                    <p class="text-muted text-sm">Menampilkan 10 transaksi terakhir.</p>
                    <a href="{{ route('history.index') }}" class="btn btn-primary">
                        Lihat semua transaksi <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </a>
                </div>
            @elseif ($rows->hasPages())
                <div class="card-foot">
                    {{ $rows->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
