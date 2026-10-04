@extends('layouts.app')

@section('title', 'Transaksi')
@section('page-title', 'Transaksi')
@section('page-subtitle', 'Semua catatan pemasukan, pengeluaran, dan transfer')

@section('content')
    {{-- ---------- filters ---------- --}}
    <form method="GET" action="{{ route('transactions.index') }}" class="card card-pad mb-4">
        <div class="grid-2">
            <div class="field" style="margin:0">
                <label class="label" for="q">Cari</label>
                <input type="search" id="q" name="q" class="input" value="{{ $filter['q'] ?? '' }}"
                       placeholder="Keterangan atau catatan…">
            </div>

            <div class="field" style="margin:0">
                <label class="label" for="type">Jenis</label>
                <select id="type" name="type" class="select">
                    <option value="">Semua jenis</option>
                    @foreach (['income' => 'Pemasukan', 'expense' => 'Pengeluaran', 'transfer' => 'Transfer'] as $val => $label)
                        <option value="{{ $val }}" @selected(($filter['type'] ?? '') === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="field" style="margin:0">
                <label class="label" for="from">Dari tanggal</label>
                <input type="date" id="from" name="from" class="input" value="{{ $filter['from'] ?? '' }}">
            </div>

            <div class="field" style="margin:0">
                <label class="label" for="to">Sampai tanggal</label>
                <input type="date" id="to" name="to" class="input" value="{{ $filter['to'] ?? '' }}">
            </div>
        </div>

        <div class="flex gap-2 mt-4 flex-wrap">
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="fa-solid fa-filter" aria-hidden="true"></i> Terapkan
            </button>
            @if (array_filter($filter))
                <a href="{{ route('transactions.index') }}" class="btn btn-ghost btn-sm">Reset filter</a>
            @endif

            <span class="flex-1"></span>

            <a href="{{ route('transactions.create') }}" class="btn btn-primary btn-sm">
                <i class="fa-solid fa-plus" aria-hidden="true"></i> Tambah
            </a>
        </div>
    </form>

    {{-- ---------- table ---------- --}}
    <div class="card">
        <div class="card-head">
            <h2 class="font-semibold">
                {{ $rows->total() }} transaksi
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
                                <td class="text-sm" style="white-space:nowrap">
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
                                    <div class="text-sm text-muted truncate" style="max-width:200px">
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
                                    <a href="{{ route('transactions.edit', $trx) }}"
                                       class="btn btn-ghost btn-icon btn-sm" aria-label="Edit transaksi">
                                        <i class="fa-solid fa-pen" aria-hidden="true"></i>
                                    </a>
                                    <form method="POST" action="{{ route('transactions.destroy', $trx) }}"
                                          style="display:inline"
                                          data-confirm="Hapus transaksi ini? Saldo aset akan dikembalikan seperti semula."
                                          data-confirm-title="Hapus transaksi"
                                          data-confirm-text="Ya, hapus"
                                          data-confirm-danger="true">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-ghost btn-icon btn-sm"
                                                aria-label="Hapus transaksi"
                                                style="color:var(--expense)">
                                            <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($rows->hasPages())
                <div class="card-foot">
                    {{ $rows->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
