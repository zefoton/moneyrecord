@extends('layouts.app')

@section('title', 'Aset')
@section('page-title', 'Aset')
@section('page-subtitle', 'Total saldo ' . \App\Support\Money::rupiah($totalSaldo))

@section('content')
    {{-- ---------- Total Balance Hero Card (Nominal left, Area chart right) ---------- --}}
    <div class="card card-pad mb-4 overflow-hidden">
        <div class="flex items-center justify-between gap-4 flex-wrap">
            <div class="min-0 flex-1">
                <span class="asset-hero-label text-sm font-semibold uppercase tracking-wider text-muted">Total Saldo Keuangan</span>
                <p class="amount asset-hero-nominal font-bold mt-1.5 mb-2.5">{{ \App\Support\Money::rupiah($totalSaldo) }}</p>
                <div class="asset-hero-meta flex items-center gap-2 flex-wrap text-sm text-subtle">
                    <span><i class="fa-solid fa-wallet text-brand" aria-hidden="true"></i> {{ $aset->count() }} aset terdaftar</span>
                    <span>&bull;</span>
                    <span>Fluktuasi 30 hari terakhir</span>
                </div>
            </div>
            <div class="asset-hero-chart flex-1 min-w-260">
                @if (!empty($chartSaldo))
                    {!! \App\Support\SvgChart::area($chartSaldo, 30) !!}
                @endif
            </div>
        </div>
    </div>

    {{-- ---------- Action Bar & View Switcher ---------- --}}
    <div class="flex items-center justify-between gap-3 mb-4 flex-wrap">
        <div class="flex items-center gap-2">
            <div class="btn-group" role="group" aria-label="Pilih tampilan">
                <a href="{{ request()->fullUrlWithQuery(['view' => 'grid']) }}"
                   class="btn btn-sm {{ $viewMode === 'grid' ? 'btn-primary' : 'btn-secondary' }}"
                   title="Tampilan Kolom / Grid" aria-label="Tampilan Kolom">
                    <i class="fa-solid fa-grip" aria-hidden="true"></i>
                    <span>Kolom</span>
                </a>
                <a href="{{ request()->fullUrlWithQuery(['view' => 'list']) }}"
                   class="btn btn-sm {{ $viewMode === 'list' ? 'btn-primary' : 'btn-secondary' }}"
                   title="Tampilan List / Tabel" aria-label="Tampilan List">
                    <i class="fa-solid fa-list" aria-hidden="true"></i>
                    <span>List</span>
                </a>
            </div>
            <span class="text-xs text-muted">{{ $aset->count() }} aset tersimpan</span>
        </div>
        <div class="flex items-center gap-2">
            @if ($aset->count() >= 2)
                <button type="button" class="btn btn-secondary btn-sm" data-open-modal="asset-quick-transfer">
                    <i class="fa-solid fa-arrow-right-arrow-left" aria-hidden="true"></i> Transfer Saldo
                </button>
            @endif
            <button type="button" class="btn btn-primary btn-sm" data-open-modal="asset-create">
                <i class="fa-solid fa-plus" aria-hidden="true"></i> Tambah Aset
            </button>
        </div>
    </div>

    @if ($aset->isEmpty())
        <div class="card">
            <div class="empty">
                <span class="empty-icon"><i class="fa-solid fa-wallet" aria-hidden="true"></i></span>
                <p class="empty-title">Belum ada aset</p>
                <p class="empty-text">Tambahkan dompet, rekening, atau investasi untuk mulai mencatat transaksi.</p>
                <button type="button" class="btn btn-primary btn-sm" data-open-modal="asset-create">
                    Tambah Aset Pertama
                </button>
            </div>
        </div>
    @elseif ($viewMode === 'list')
        <div class="card">
            <div class="table-wrap">
                <table class="table">
                    <caption class="sr-only">Daftar Aset Keuangan</caption>
                    <thead>
                        <tr>
                            <th>Aset</th>
                            <th>Jenis</th>
                            <th>Transaksi</th>
                            <th class="num">Saldo</th>
                            <th>Status</th>
                            <th class="num">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($aset as $item)
                            <tr data-asset-card="{{ $item->id }}">
                                <td>
                                    <div class="font-semibold">{{ $item->name }}</div>
                                </td>
                                <td>
                                    <span class="text-xs text-muted">
                                        <i class="{{ \App\Models\AssetType::from($item->type)->icon() }}" aria-hidden="true"></i>
                                        {{ \App\Models\AssetType::from($item->type)->label() }}
                                    </span>
                                </td>
                                <td>
                                    <span class="text-xs">{{ $item->transactions_count }} transaksi</span>
                                </td>
                                <td class="num">
                                    <span class="amount font-semibold {{ $item->balance < 0 ? 'text-expense' : '' }}">
                                        {{ \App\Support\Money::rupiah($item->balance) }}
                                    </span>
                                </td>
                                <td>
                                    @if (in_array($item->id, $terpilih, true))
                                        <span class="badge badge-brand">Uangmu</span>
                                    @else
                                        <span class="text-xs text-subtle">&mdash;</span>
                                    @endif
                                </td>
                                <td class="num">
                                    <div class="flex items-center justify-end gap-1">
                                        <button type="button" class="btn btn-secondary btn-sm"
                                                data-edit-asset="{{ $item->id }}"
                                                data-asset-name="{{ $item->name }}"
                                                data-asset-balance="{{ $item->balance }}"
                                                data-asset-type="{{ $item->type }}">
                                            <i class="fa-solid fa-pen" aria-hidden="true"></i> Edit
                                        </button>
                                        <form method="POST" action="{{ route('assets.destroy', $item) }}"
                                              data-confirm="Hapus aset &quot;{{ $item->name }}&quot;? Aset hanya bisa dihapus kalau saldonya Rp 0."
                                              data-confirm-title="Hapus aset"
                                              data-confirm-text="Ya, hapus"
                                              data-confirm-danger="true">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-ghost btn-icon btn-sm text-expense"
                                                    aria-label="Hapus aset">
                                                <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="grid-2">
            @foreach ($aset as $item)
                <div class="card card-hover" data-asset-card="{{ $item->id }}">
                    <div class="card-body">
                        <div class="flex items-start justify-between gap-3 mb-3">
                            <div class="min-0">
                                <h3 class="font-semibold truncate">{{ $item->name }}</h3>
                                <p class="text-xs text-subtle">
                                    <i class="{{ \App\Models\AssetType::from($item->type)->icon() }}" aria-hidden="true"></i>
                                    {{ \App\Models\AssetType::from($item->type)->label() }}
                                    &middot; {{ $item->transactions_count }} transaksi
                                </p>
                            </div>
                            @if (in_array($item->id, $terpilih, true))
                                <span class="badge badge-brand">Uangmu</span>
                            @endif
                        </div>

                        <p class="amount amount-lg {{ $item->balance < 0 ? 'text-expense' : 'text-neutral' }}">
                            {{ \App\Support\Money::rupiah($item->balance) }}
                        </p>
                    </div>

                    <div class="card-foot flex gap-2 justify-end">
                        <button type="button" class="btn btn-secondary btn-sm"
                                data-asset-id="{{ $item->id }}"
                                data-asset-name="{{ $item->name }}"
                                data-asset-balance="{{ $item->balance }}"
                                data-asset-type="{{ $item->type }}">
                            <i class="fa-solid fa-pen" aria-hidden="true"></i> Edit
                        </button>
                        <form method="POST" action="{{ route('assets.destroy', $item) }}"
                              data-confirm="Hapus aset &quot;{{ $item->name }}&quot;? Aset hanya bisa dihapus kalau saldonya Rp 0."
                              data-confirm-title="Hapus aset"
                              data-confirm-text="Ya, hapus"
                              data-confirm-danger="true">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-ghost btn-icon btn-sm text-expense"
                                    aria-label="Hapus aset">
                                <i class="fa-solid fa-trash" aria-hidden="true"></i>
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- ---------- create modal ---------- --}}
    <div class="modal-backdrop" id="asset-create" hidden>
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="asset-create-title">
            <div class="modal-head">
                <h2 class="font-semibold" id="asset-create-title">Tambah Aset</h2>
                <button type="button" class="btn btn-ghost btn-icon btn-sm" data-close-modal aria-label="Tutup">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>
            <form method="POST" action="{{ route('assets.store') }}">
                @csrf
                <div class="modal-body">
                    <div class="field">
                        <label class="label" for="name">Nama Aset <span class="req">*</span></label>
                        <input type="text" id="name" name="name" class="input @error('name') is-invalid @enderror" required maxlength="100"
                               placeholder="Contoh: BCA Tabungan">
                        @error('name')<p class="field-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="field">
                        <label class="label" for="type">Jenis <span class="req">*</span></label>
                        <select id="type" name="type" class="select" required>
                            @foreach ($jenisAset as $j)
                                <option value="{{ $j->value }}" @selected(old('type') === $j->value)>{{ $j->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field mb-0">
                        <label class="label" for="balance">Saldo Awal</label>
                        <div class="input-group">
                            <span class="input-affix input-affix-start">{{ \App\Support\Money::symbol() }}</span>
                            <input type="text" inputmode="numeric" id="balance" name="balance" class="input"
                                   value="{{ old('balance', '0') }}" placeholder="0">
                        </div>
                        <p class="field-hint">Isi saldo sekarang supaya angka di Dashboard akurat.</p>
                    </div>
                </div>
                <div class="modal-foot">
                    <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Aset</button>
                </div>
            </form>
        </div>
    </div>

    {{-- ---------- edit modal (populated by JS) ---------- --}}
    <div class="modal-backdrop" id="asset-edit" hidden>
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="asset-edit-title">
            <div class="modal-head">
                <h2 class="font-semibold" id="asset-edit-title">Edit Aset</h2>
                <button type="button" class="btn btn-ghost btn-icon btn-sm" data-close-modal aria-label="Tutup">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>
            <form method="POST" id="asset-edit-form">
                @csrf @method('PUT')
                <div class="modal-body">
                    <div class="alert alert-warning mb-4">
                        <i class="fa-solid fa-triangle-exclamation alert-icon" aria-hidden="true"></i>
                        <div>Menimpa saldo <strong>menghapus efek transaksi lama</strong> pada aset ini. Gunakan hanya untuk mencocokkan dengan buku catatanmu.</div>
                    </div>

                    <div class="field">
                        <label class="label" for="edit-name">Nama Aset <span class="req">*</span></label>
                        <input type="text" id="edit-name" name="name" class="input" required maxlength="100">
                    </div>

                    <div class="field">
                        <label class="label" for="edit-type">Jenis <span class="req">*</span></label>
                        <select id="edit-type" name="type" class="select" required>
                            @foreach ($jenisAset as $j)
                                <option value="{{ $j->value }}">{{ $j->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field mb-0">
                        <label class="label" for="edit-balance">Saldo <span class="req">*</span></label>
                        <div class="input-group">
                            <span class="input-affix input-affix-start">{{ \App\Support\Money::symbol() }}</span>
                            <input type="text" inputmode="numeric" id="edit-balance" name="balance" class="input" required>
                        </div>
                    </div>
                </div>
                <div class="modal-foot">
                    <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- ---------- quick transfer modal ---------- --}}
    <div class="modal-backdrop" id="asset-quick-transfer" hidden>
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="asset-transfer-title">
            <div class="modal-head">
                <h2 class="font-semibold" id="asset-transfer-title">Transfer Saldo Antar Aset</h2>
                <button type="button" class="btn btn-ghost btn-icon btn-sm" data-close-modal aria-label="Tutup">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>
            <form method="POST" action="{{ route('transactions.store') }}">
                @csrf
                <input type="hidden" name="type" value="transfer">
                <div class="modal-body">
                    <div class="grid-2 mb-3">
                        <div class="field m-0">
                            <label class="label" for="qt-asset-from">Dari Aset (Asal) <span class="req">*</span></label>
                            <select id="qt-asset-from" name="asset_id" class="select" required>
                                <option value="">— Pilih aset asal —</option>
                                @foreach ($aset as $a)
                                    <option value="{{ $a->id }}">{{ $a->name }} ({{ \App\Support\Money::rupiah($a->balance) }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field m-0">
                            <label class="label" for="qt-asset-to">Ke Aset (Tujuan) <span class="req">*</span></label>
                            <select id="qt-asset-to" name="to_asset_id" class="select" required>
                                <option value="">— Pilih aset tujuan —</option>
                                @foreach ($aset as $a)
                                    <option value="{{ $a->id }}">{{ $a->name }} ({{ \App\Support\Money::rupiah($a->balance) }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="grid-2 mb-3">
                        <div class="field m-0">
                            <label class="label" for="qt-amount">Nominal Transfer <span class="req">*</span></label>
                            <div class="input-group">
                                <span class="input-affix input-affix-start">{{ \App\Support\Money::symbol() }}</span>
                                <input type="text" inputmode="numeric" id="qt-amount" name="amount" class="input" placeholder="0" required>
                            </div>
                        </div>
                        <div class="field m-0">
                            <label class="label" for="qt-date">Tanggal <span class="req">*</span></label>
                            <input type="date" id="qt-date" name="date" class="input" value="{{ now()->format('Y-m-d') }}" required>
                        </div>
                    </div>
                    <div class="field m-0">
                        <label class="label" for="qt-desc">Keterangan (Opsional)</label>
                        <input type="text" id="qt-desc" name="description" class="input" placeholder="Transfer saldo antar dompet" value="Transfer saldo">
                    </div>
                </div>
                <div class="modal-foot">
                    <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-arrow-right-arrow-left" aria-hidden="true"></i> Transfer Sekarang
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
document.addEventListener('DOMContentLoaded', function () {
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-edit-asset], [data-asset-id]');
        if (!btn) return;

        const assetId = btn.dataset.editAsset || btn.dataset.assetId;
        const modal = document.getElementById('asset-edit');

        modal.querySelector('#asset-edit-form').action = '/aset/' + assetId;
        modal.querySelector('#edit-name').value = btn.dataset.assetName || '';
        modal.querySelector('#edit-type').value = btn.dataset.assetType || 'cash';
        modal.querySelector('#edit-balance').value =
            Math.round(parseFloat(btn.dataset.assetBalance) || 0);

        window.MoneyRecord.openModal(modal);
    });
});
</script>
@endpush
