@extends('layouts.app')

@section('title', 'Transaksi · ' . $book->name)
@section('page-title', 'Transaksi Catatan Bersama')
@section('page-subtitle', $book->name . ' · Periode ' . $labelPeriode)

@section('content')

@include('pages.shared.partials.shared-sidebar')

<div class="card card-pad mb-4">
    <div class="flex items-center justify-between gap-3 flex-wrap">
        <form method="GET" action="{{ route('shared.transactions', $book) }}" class="flex items-center gap-2 flex-wrap">
            <div class="flex items-center gap-1">
                <label for="strx_from" class="text-xs text-muted font-medium">Dari:</label>
                <input type="date" id="strx_from" name="from" value="{{ $dari->format('Y-m-d') }}"
                       class="input select-compact input-auto-sm">
            </div>
            <div class="flex items-center gap-1">
                <label for="strx_to" class="text-xs text-muted font-medium">Sampai:</label>
                <input type="date" id="strx_to" name="to" value="{{ $sampai->format('Y-m-d') }}"
                       class="input select-compact input-auto-sm">
            </div>
            <select name="type" class="select select-compact input-auto-sm">
                <option value="">Semua Tipe</option>
                <option value="income" @selected(request('type') === 'income')>Pemasukan</option>
                <option value="expense" @selected(request('type') === 'expense')>Pengeluaran</option>
            </select>
            <button type="submit" class="btn btn-secondary btn-sm">
                <i class="fa-solid fa-filter" aria-hidden="true"></i> Filter
            </button>
        </form>

        <button type="button" class="btn btn-primary btn-sm" data-open-modal="shared-trx-create">
            <i class="fa-solid fa-plus" aria-hidden="true"></i> Catat Transaksi
        </button>
    </div>
</div>

<div class="card mb-4">
    <div class="card-head">
        <h2 class="font-semibold">Daftar Transaksi ({{ $transaksi->total() }})</h2>
    </div>
    <div class="card-body">
        @if ($transaksi->isEmpty())
            <div class="empty">
                <span class="empty-icon"><i class="fa-solid fa-receipt" aria-hidden="true"></i></span>
                <p class="empty-title">Tidak Ada Transaksi di Periode Ini</p>
                <p class="empty-text">Ubah filter tanggal atau tambahkan transaksi bersama baru.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Keterangan / Kategori</th>
                            <th>Kas / Aset</th>
                            <th>Dicatat Oleh</th>
                            <th class="num">Nominal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($transaksi as $trx)
                            <tr>
                                <td class="text-xs text-muted">
                                    {{ \App\Support\Tanggal::pendek($trx->date) }}
                                </td>
                                <td>
                                    <div class="font-semibold">{{ $trx->description ?: '-' }}</div>
                                    <div class="text-xs text-muted">{{ $trx->category?->name ?? 'Tanpa kategori' }}</div>
                                </td>
                                <td class="text-sm">
                                    <i class="fa-solid fa-wallet text-muted" aria-hidden="true"></i> {{ $trx->asset?->name }}
                                </td>
                                <td class="text-sm">
                                    <span class="badge badge-neutral">{{ $trx->user?->nama_lengkap }}</span>
                                </td>
                                <td class="num font-bold">
                                    <span class="amount {{ $trx->type === 'income' ? 'amount-income' : 'amount-expense' }}">
                                        {{ $trx->type === 'income' ? '+' : '-' }}{{ \App\Support\Money::rupiah($trx->amount) }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $transaksi->links() }}
            </div>
        @endif
    </div>
</div>

{{-- ---------- Modal: Tambah Transaksi Bersama ---------- --}}
<div class="modal-backdrop" id="shared-trx-create" hidden>
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="shared-trx-title-page">
        <div class="modal-head">
            <h2 class="font-semibold" id="shared-trx-title-page">Catat Transaksi Bersama</h2>
            <button type="button" class="btn btn-ghost btn-icon btn-sm" data-close-modal aria-label="Tutup">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>
        <form method="POST" action="{{ route('shared.transactions.store', $book) }}">
            @csrf
            <div class="modal-body">
                <div class="grid-2 mb-3">
                    <div class="field m-0">
                        <label class="label" for="st2_type">Jenis Transaksi</label>
                        <select id="st2_type" name="type" class="select" required>
                            <option value="expense">Pengeluaran (Uang Keluar)</option>
                            <option value="income">Pemasukan / Iuran (Uang Masuk)</option>
                        </select>
                    </div>
                    <div class="field m-0">
                        <label class="label" for="st2_amount">Nominal (Rp) <span class="text-expense">*</span></label>
                        <input type="number" id="st2_amount" name="amount" class="input" min="1" step="any" required placeholder="0">
                    </div>
                </div>

                <div class="grid-2 mb-3">
                    <div class="field m-0">
                        <label class="label" for="st2_date">Tanggal</label>
                        <input type="date" id="st2_date" name="date" class="input" value="{{ now()->format('Y-m-d') }}" required>
                    </div>
                    <div class="field m-0">
                        <label class="label" for="st2_asset">Aset yang Digunakan / Sumber Dana <span class="text-expense">*</span></label>
                        <select id="st2_asset" name="asset_id" class="select" required>
                            @if (isset($personalAssets) && $personalAssets->isNotEmpty())
                                <optgroup label="Aset Pribadi Anda (Saldo berkurang & dicatat sbg Pengeluaran)">
                                    @foreach ($personalAssets as $pa)
                                        <option value="personal:{{ $pa->id }}">[Pribadi] {{ $pa->name }} ({{ \App\Support\Money::rupiah($pa->balance) }})</option>
                                    @endforeach
                                </optgroup>
                            @endif
                            @if ($assets->isNotEmpty())
                                <optgroup label="Kas Catatan Bersama (Menggunakan saldo kas bersama)">
                                    @foreach ($assets as $a)
                                        <option value="shared:{{ $a->id }}">[Kas Bersama] {{ $a->name }} ({{ \App\Support\Money::rupiah($a->balance) }})</option>
                                    @endforeach
                                </optgroup>
                            @endif
                        </select>
                        <p class="text-xs text-muted mt-1">Pilih aset pribadi untuk mentransfer/menalangi dari dompet pribadi Anda.</p>
                    </div>
                </div>

                <div class="field mb-3">
                    <label class="label" for="st2_category">Kategori</label>
                    <select id="st2_category" name="category_id" class="select">
                        <option value="">Pilih Kategori (opsional)</option>
                        @foreach ($categories as $c)
                            <option value="{{ $c->id }}">{{ $c->name }} ({{ $c->type === 'income' ? 'Pemasukan' : 'Pengeluaran' }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label class="label" for="st2_desc">Keterangan Transaksi</label>
                    <input type="text" id="st2_desc" name="description" class="input" placeholder="Contoh: Beli makan siang, Iuran kas mingguan">
                </div>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-check" aria-hidden="true"></i> Simpan Transaksi
                </button>
            </div>
        </form>
    </div>
</div>

@endsection
