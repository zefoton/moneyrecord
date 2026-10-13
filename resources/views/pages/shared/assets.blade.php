@extends('layouts.app')

@section('title', 'Kas & Aset · ' . $book->name)
@section('page-title', 'Kas & Aset Bersama')
@section('page-subtitle', 'Total saldo kas bersama ' . \App\Support\Money::rupiah($totalSaldo))

@section('content')

@include('pages.shared.partials.shared-sidebar')

<div class="flex items-center justify-between gap-3 mb-4 flex-wrap">
    <div class="flex items-center gap-2">
        <span class="badge badge-brand">{{ $assets->count() }} Kas / Aset Bersama</span>
        <span class="text-sm text-muted">Aset kas yang digunakan bersama oleh seluruh anggota.</span>
    </div>
    <div class="flex items-center gap-2">
        <div class="btn-group" role="group" aria-label="Tampilan">
            <a href="{{ route('shared.assets', [$book, 'view' => 'grid']) }}"
               class="btn btn-sm {{ $viewMode === 'grid' ? 'btn-primary' : 'btn-secondary' }}"
               title="Tampilan Kolom (Grid)">
                <i class="fa-solid fa-table-cells-large" aria-hidden="true"></i> Kolom
            </a>
            <a href="{{ route('shared.assets', [$book, 'view' => 'list']) }}"
               class="btn btn-sm {{ $viewMode === 'list' ? 'btn-primary' : 'btn-secondary' }}"
               title="Tampilan List (Tabel)">
                <i class="fa-solid fa-list" aria-hidden="true"></i> List
            </a>
        </div>
        <button type="button" class="btn btn-primary btn-sm" data-open-modal="shared-asset-create">
            <i class="fa-solid fa-plus" aria-hidden="true"></i> Tambah Kas Bersama
        </button>
    </div>
</div>

{{-- Hero 1-kolom Total Saldo Kas Bersama --}}
<div class="card card-pad mb-4">
    <div class="flex items-center justify-between gap-4 flex-wrap">
        <div>
            <span class="text-xs font-semibold text-muted text-uppercase">Total Saldo Kas Bersama</span>
            <p class="amount text-3xl font-extrabold mt-1 mb-1">{{ \App\Support\Money::rupiah($totalSaldo) }}</p>
            <p class="text-xs text-muted m-0">Tersedia di {{ $assets->count() }} dompet/rekening bersama</p>
        </div>
        <div class="text-right">
            <span class="badge badge-brand"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Kas Terverifikasi</span>
        </div>
    </div>
</div>

@if ($assets->isEmpty())
    <div class="card card-pad">
        <div class="empty">
            <span class="empty-icon"><i class="fa-solid fa-wallet" aria-hidden="true"></i></span>
            <p class="empty-title">Belum Ada Kas Bersama</p>
            <p class="empty-text">Tambahkan kas, rekening bank, atau e-wallet bersama untuk mulai mencatat.</p>
            <button type="button" class="btn btn-primary btn-sm" data-open-modal="shared-asset-create">
                Tambah Kas Pertama
            </button>
        </div>
    </div>
@elseif ($viewMode === 'list')
    <div class="card mb-4">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nama Kas / Aset</th>
                        <th>Tipe</th>
                        <th>Transaksi</th>
                        <th class="num">Saldo Saat Ini</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($assets as $item)
                        <tr>
                            <td>
                                <div class="font-semibold">{{ $item->name }}</div>
                            </td>
                            <td>
                                <span class="badge badge-neutral">
                                    <i class="{{ \App\Models\AssetType::from($item->type)->icon() }}" aria-hidden="true"></i>
                                    {{ \App\Models\AssetType::from($item->type)->label() }}
                                </span>
                            </td>
                            <td class="text-sm text-muted">
                                {{ $item->transactions_count }} transaksi
                            </td>
                            <td class="num font-bold">
                                <span class="amount amount-lg {{ $item->balance < 0 ? 'text-expense' : 'text-neutral' }}">
                                    {{ \App\Support\Money::rupiah($item->balance) }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@else
    <div class="grid-2 mb-4">
        @foreach ($assets as $item)
            <div class="card card-hover card-pad flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-2">
                        <h3 class="font-semibold truncate m-0">{{ $item->name }}</h3>
                        <span class="stat-icon stat-icon-sm">
                            <i class="{{ \App\Models\AssetType::from($item->type)->icon() }} text-brand" aria-hidden="true"></i>
                        </span>
                    </div>
                    <p class="amount text-2xl font-bold my-2 {{ $item->balance < 0 ? 'text-expense' : 'text-neutral' }}">
                        {{ \App\Support\Money::rupiah($item->balance) }}
                    </p>
                    <p class="text-xs text-muted m-0">
                        {{ \App\Models\AssetType::from($item->type)->label() }} &middot; {{ $item->transactions_count }} transaksi
                    </p>
                </div>
            </div>
        @endforeach
    </div>
@endif

{{-- Modal Tambah Kas Bersama --}}
<div class="modal-backdrop" id="shared-asset-create" hidden>
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="shared-asset-title">
        <div class="modal-head">
            <h2 class="font-semibold" id="shared-asset-title">Tambah Kas Bersama</h2>
            <button type="button" class="btn btn-ghost btn-icon btn-sm" data-close-modal aria-label="Tutup">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>
        <form method="POST" action="{{ route('shared.assets.store', $book) }}">
            @csrf
            <div class="modal-body">
                <div class="field">
                    <label class="label" for="sa_name">Nama Kas / Rekening <span class="text-expense">*</span></label>
                    <input type="text" id="sa_name" name="name" class="input" placeholder="Contoh: Kas Kecil, Rekening BCA Bersama" required>
                </div>
                <div class="field">
                    <label class="label" for="sa_type">Jenis Aset</label>
                    <select id="sa_type" name="type" class="select" required>
                        <option value="cash">Tunai / Dompet Kas</option>
                        <option value="bank">Rekening Bank</option>
                        <option value="other">E-Wallet / Lainnya</option>
                        <option value="investment">Investasi Bersama</option>
                    </select>
                </div>
                <div class="field">
                    <label class="label" for="sa_balance">Saldo Awal (Rp)</label>
                    <input type="number" id="sa_balance" name="balance" class="input" value="0" step="any" required>
                </div>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Kas</button>
            </div>
        </form>
    </div>
</div>

@endsection
