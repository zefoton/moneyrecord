@extends('layouts.app')

@php
    $isEdit = $debt !== null;
    $defaultType = $isEdit ? $debt->type : (request('type', 'piutang'));
@endphp

@section('title', $isEdit ? 'Edit ' . ucfirst($debt->type) : 'Catat ' . ucfirst($defaultType))
@section('page-title', $isEdit ? 'Edit ' . ucfirst($debt->type) : 'Catat ' . ucfirst($defaultType))
@section('page-subtitle', $isEdit ? 'Perbarui data hutang piutang ini' : 'Saldo asetmu akan otomatis menyesuaikan saat disimpan')

@section('content')
    {{-- live preview of the balance effect --}}
    <div class="card card-pad mb-4" id="effect-preview" style="background:var(--brand-50);border-color:var(--brand-200)" hidden>
        <div class="flex items-center gap-3">
            <i class="fa-solid fa-calculator" aria-hidden="true" style="font-size:1.2rem;color:var(--brand-600)"></i>
            <div>
                <p class="font-semibold" id="effect-text"></p>
                <p class="text-sm text-muted" id="effect-detail"></p>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ $isEdit ? route('debts.update', $debt) : route('debts.store') }}">
        @csrf
        @if ($isEdit) @method('PUT') @endif

        <div class="card">
            <div class="card-head"><h2 class="font-semibold">Detail</h2></div>
            <div class="card-body">
                <div class="grid-2">
                    <div class="field" style="margin:0">
                        <label class="label" for="type">Jenis <span class="req">*</span></label>
                        <select id="type" name="type" class="select" required>
                            <option value="piutang" @selected($defaultType === 'piutang')>Piutang — orang utang ke kamu</option>
                            <option value="hutang" @selected($defaultType === 'hutang')>Hutang — kamu utang ke orang</option>
                        </select>
                    </div>

                    <div class="field" style="margin:0">
                        <label class="label" for="name">Nama pihak <span class="req">*</span></label>
                        <input type="text" id="name" name="name" class="input" required maxlength="100"
                               value="{{ old('name', $debt?->name) }}" placeholder="Contoh: Budi Santoso">
                        @error('name')<p class="field-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="field" style="margin:0">
                        <label class="label" for="amount">Nominal <span class="req">*</span></label>
                        <div class="input-group">
                            <span class="input-affix" style="border-radius:var(--radius-sm) 0 0 var(--radius-sm)">Rp</span>
                            <input type="text" inputmode="numeric" id="amount" name="amount" class="input"
                                   required placeholder="0"
                                   value="{{ old('amount', $debt ? \App\Support\Money::parse($debt->amount) : '') }}">
                        </div>
                        @error('amount')<p class="field-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="field" style="margin:0">
                        <label class="label" for="asset_id">Aset yang dipakai <span class="req">*</span></label>
                        <select id="asset_id" name="asset_id" class="select" required>
                            <option value="">— Pilih aset —</option>
                            @foreach ($aset as $a)
                                <option value="{{ $a->id }}"
                                        @selected(old('asset_id', $debt?->asset_id) === $a->id)>
                                    {{ $a->name }} ({{ \App\Support\Money::rupiah($a->balance) }})
                                </option>
                            @endforeach
                        </select>
                        <p class="field-hint">
                            Piutang: pilih aset tempat uang itu tadinya berada. Hutang: pilih aset yang menerima uang.
                        </p>
                        @error('asset_id')<p class="field-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="field" style="margin:0">
                        <label class="label" for="date">Tanggal <span class="req">*</span></label>
                        <input type="date" id="date" name="date" class="input" required
                               value="{{ old('date', $debt?->date?->toDateString() ?? now()->toDateString()) }}">
                        @error('date')<p class="field-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="field" style="margin:0">
                        <label class="label" for="due_date">Jatuh Tempo <span class="text-muted">(opsional)</span></label>
                        <input type="date" id="due_date" name="due_date" class="input"
                               value="{{ old('due_date', $debt?->due_date?->toDateString()) }}">
                        <p class="field-hint">Isi supaya kamu dapat pengingat Telegram.</p>
                        @error('due_date')<p class="field-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="field" style="margin:0;grid-column:1/-1">
                        <label class="label" for="contact_id">Kontak <span class="text-muted">(opsional)</span></label>
                        <select id="contact_id" name="contact_id" class="select">
                            <option value="">— Tanpa kontak —</option>
                            @foreach ($kontak as $c)
                                <option value="{{ $c->id }}" @selected(old('contact_id', $debt?->contact_id) === $c->id)>
                                    {{ $c->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field" style="margin:0;grid-column:1/-1">
                        <label class="label" for="description">Keterangan</label>
                        <textarea id="description" name="description" class="textarea" rows="3" maxlength="1000"
                                  placeholder="Contoh: Pinjam buat modal usaha, tempo akhir bulan">{{ old('description', $debt?->description) }}</textarea>
                    </div>
                </div>
            </div>
            <div class="card-foot flex gap-2 justify-end">
                <a href="{{ route('debts.index') }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-check" aria-hidden="true"></i>
                    {{ $isEdit ? 'Simpan Perubahan' : 'Simpan' }}
                </button>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
document.addEventListener('DOMContentLoaded', function () {
    const typeEl = document.getElementById('type');
    const amountEl = document.getElementById('amount');
    const assetEl = document.getElementById('asset_id');
    const box = document.getElementById('effect-preview');
    const text = document.getElementById('effect-text');
    const detail = document.getElementById('effect-detail');

    function rupiah(v) {
        return 'Rp ' + Math.round(Number(v) || 0).toLocaleString('id-ID');
    }

    function sync() {
        const amount = Number(String(amountEl.value).replace(/\D/g, '')) || 0;
        const assetName = assetEl.selectedOptions[0]?.textContent?.split(' (')[0] || '';

        if (!amount || !assetName) { box.hidden = true; return; }

        box.hidden = false;

        if (typeEl.value === 'piutang') {
            text.textContent = 'Saldo ' + assetName + ' akan berkurang ' + rupiah(amount) + '.';
            detail.textContent = 'Uang ini dianggap sudah keluar karena ada di tangan ' +
                (document.getElementById('name').value || ' pihak tersebut') + '.';
        } else {
            text.textContent = 'Saldo ' + assetName + ' akan bertambah ' + rupiah(amount) + '.';
            detail.textContent = 'Uang ini dianggap sudah masuk karena kamu menerimanya sebagai pinjaman.';
        }
    }

    [typeEl, amountEl, assetEl, document.getElementById('name')].forEach(function (el) {
        el?.addEventListener('input', sync);
        el?.addEventListener('change', sync);
    });

    sync();
});
</script>
@endpush
