@extends('layouts.app')

@section('title', 'Aset')
@section('page-title', 'Aset')
@section('page-subtitle', 'Total saldo ' . \App\Support\Money::rupiah($totalSaldo))

@section('content')
    <div class="flex items-center justify-between gap-3 mb-4 flex-wrap">
        <div class="flex items-center gap-3">
            <span class="badge badge-brand">{{ $aset->count() }} aset</span>
            <span class="text-sm text-muted">
                Saldo otomatis berubah setiap ada transaksi.
            </span>
        </div>
        <button type="button" class="btn btn-primary btn-sm" data-open-modal="asset-create">
            <i class="fa-solid fa-plus" aria-hidden="true"></i> Tambah Aset
        </button>
    </div>

    <div class="stat-grid mb-4">
        <div class="stat" style="--stat-accent: var(--brand-600)">
            <div class="stat-label">Total Saldo</div>
            <p class="stat-value">{{ \App\Support\Money::rupiah($totalSaldo) }}</p>
        </div>
        @foreach (\App\Models\AssetType::cases() as $jenis)
            @php $total = $aset->where('type', $jenis->value)->sum(fn ($a) => (float) $a->balance); @endphp
            <div class="stat">
                <div class="stat-label"><i class="{{ $jenis->icon() }} text-muted" aria-hidden="true"></i> {{ $jenis->label() }}</div>
                <p class="stat-value text-lg">{{ \App\Support\Money::rupiah($total) }}</p>
            </div>
        @endforeach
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
    @else
        <div class="grid-2">
            @foreach ($aset as $item)
                <div class="card card-hover" data-asset-card="{{ $item->id }}">
                    <div class="card-body">
                        <div class="flex items-start justify-between gap-3 mb-3">
                            <div style="min-width:0">
                                <h3 class="font-semibold truncate">{{ $item->name }}</h3>
                                <p class="text-xs text-subtle">
                                    <i class="{{ \App\Models\AssetType::from($item->type)->icon() }}" aria-hidden="true"></i>
                                    {{ \App\Models\AssetType::from($item->type)->label() }}
                                    &middot; {{ $item->transactions_count }} transaksi
                                </p>
                            </div>
                            <span class="badge {{ in_array($item->id, $terpilih, true) ? 'badge-brand' : 'badge-neutral' }}">
                                {{ in_array($item->id, $terpilih, true) ? 'Uangmu' : '' }}
                            </span>
                        </div>

                        <p class="amount" style="font-size:1.5rem;color:{{ $item->balance < 0 ? 'var(--expense)' : 'inherit' }}">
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
                            <button type="submit" class="btn btn-ghost btn-icon btn-sm"
                                    aria-label="Hapus aset" style="color:var(--expense)">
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
                        <input type="text" id="name" name="name" class="input" required maxlength="100"
                               placeholder="Contoh: BCA Tabungan" @error('name') is-invalid @enderror>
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

                    <div class="field" style="margin-bottom:0">
                        <label class="label" for="balance">Saldo Awal</label>
                        <div class="input-group">
                            <span class="input-affix" style="border-radius:var(--radius-sm) 0 0 var(--radius-sm)">Rp</span>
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

                    <div class="field" style="margin-bottom:0">
                        <label class="label" for="edit-balance">Saldo <span class="req">*</span></label>
                        <div class="input-group">
                            <span class="input-affix" style="border-radius:var(--radius-sm) 0 0 var(--radius-sm)">Rp</span>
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
@endsection

@push('scripts')
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
document.addEventListener('DOMContentLoaded', function () {
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-asset-id]');
        if (!btn) return;

        const modal = document.getElementById('asset-edit');

        modal.querySelector('#asset-edit-form').action = '/aset/' + btn.dataset.assetId;
        modal.querySelector('#edit-name').value = btn.dataset.assetName || '';
        modal.querySelector('#edit-type').value = btn.dataset.assetType || 'cash';
        modal.querySelector('#edit-balance').value =
            Math.round(parseFloat(btn.dataset.assetBalance) || 0);

        window.MoneyRecord.openModal(modal);
    });
});
</script>
@endpush
