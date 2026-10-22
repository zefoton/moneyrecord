@extends('layouts.app')

@php $editing = $transaction !== null; @endphp

@section('title', $editing ? 'Edit Transaksi' : 'Tambah Transaksi')
@section('page-title', $editing ? 'Edit Transaksi' : 'Tambah Transaksi')
@section('page-subtitle', $editing ? 'Ubah data transaksi ini' : 'Catat satu atau banyak transaksi sekaligus')

@section('content')
    @if ($aset->isEmpty())
        <div class="alert alert-warning mb-4">
            <i class="fa-solid fa-triangle-exclamation alert-icon" aria-hidden="true"></i>
            <div>
                <strong>Kamu belum punya aset.</strong>
                Transaksi selalu butuh aset. <a href="{{ route('assets.index') }}">Tambah aset dulu</a>.
            </div>
        </div>
    @endif

    <form method="POST"
          action="{{ $editing ? route('transactions.update', $transaction) : route('transactions.store') }}"
          id="trx-form"
          enctype="multipart/form-data">
        @csrf
        @if ($editing) @method('PUT') @endif

        {{-- ============ edit mode: single row ============ --}}
        @if ($editing)
            <div class="card">
                <div class="card-head"><h2 class="font-semibold">Detail Transaksi</h2></div>
                <div class="card-body">
                    @include('pages.partials.trx-fields', ['row' => $transaction, 'index' => 0, 'edit' => true])
                </div>
                <div class="card-foot flex gap-2 justify-end">
                    <a href="{{ route('transactions.index') }}" class="btn btn-secondary">Batal</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-check" aria-hidden="true"></i> Simpan Perubahan
                    </button>
                </div>
            </div>
        @else
            {{-- ============ create mode: multi-row batch ============ --}}
            <div class="flex items-center justify-between gap-3 mb-4 flex-wrap">
                <div class="flex gap-2">
                    <button type="button" class="btn btn-secondary btn-sm" id="add-row">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i> Tambah Baris
                    </button>
                    <button type="button" class="btn btn-ghost btn-sm" id="clone-row">
                        <i class="fa-solid fa-copy" aria-hidden="true"></i> Salin Baris Terakhir
                    </button>
                </div>

                <label class="checkbox">
                    <input type="checkbox" id="same-as-first">
                    <span class="text-sm">Samakan aset &amp; kategori untuk semua baris</span>
                </label>
            </div>

            <div id="rows-container">
                {{-- one template row; JS clones it for the "add row" button --}}
                <template id="row-template">
                    <div class="card card-pad mb-3 trx-row">
                        @include('pages.partials.trx-fields', ['row' => null, 'index' => '__INDEX__'])
                    </div>
                </template>

                <div class="card card-pad mb-3 trx-row">
                    @include('pages.partials.trx-fields', ['row' => null, 'index' => 0])
                </div>
            </div>

            <div class="card card-pad mb-4 brand-tinted">
                <div class="flex items-center justify-between">
                    <span class="font-semibold">Total baris</span>
                    <span class="amount text-lg" id="row-count">1</span>
                </div>
            </div>

            <div class="flex gap-2 justify-end flex-wrap">
                <a href="{{ route('transactions.index') }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="fa-solid fa-check" aria-hidden="true"></i> Simpan Semua
                </button>
            </div>
        @endif
    </form>
@endsection

@push('scripts')
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('trx-form');
    const container = document.getElementById('rows-container');
    const template = document.getElementById('row-template');

    // Type <-> fields: transfers need a destination, not a category.
    function syncType(scope) {
        if (!scope) return;
        const type = scope.querySelector('select[name="type"], select[name$="[type]"]');
        if (!type) return;
        const isTransfer = type.value === 'transfer';
        scope.querySelectorAll('[data-when-transfer]').forEach(function (el) { el.hidden = !isTransfer; });
        scope.querySelectorAll('[data-when-not-transfer]').forEach(function (el) { el.hidden = isTransfer; });
        if (window.MoneyRecord && typeof window.MoneyRecord.filterCategoriesForType === 'function') {
            window.MoneyRecord.filterCategoriesForType(type);
        }
    }

    if (!container || !template) {
        if (form) {
            syncType(form);
            form.addEventListener('change', function (e) {
                if (e.target.matches('select[name="type"], select[name$="[type]"]')) {
                    syncType(form);
                }
            });
        }
        return;
    }

    const counter = document.getElementById('row-count');
    const sameAsFirst = document.getElementById('same-as-first');

    function renumber() {
        const rows = container.querySelectorAll('.trx-row');
        rows.forEach(function (row, i) {
            row.querySelectorAll('[name]').forEach(function (field) {
                field.name = field.name.replace(/^rows\[\d+\]/, 'rows[' + i + ']');
            });
            const removeBtn = row.querySelector('[data-remove-row]');
            if (removeBtn) removeBtn.hidden = rows.length === 1;
        });
        if (counter) counter.textContent = rows.length;
    }

    function addRow(fromLast) {
        const html = template.innerHTML.replace(/__INDEX__/g, String(Date.now()));
        const holder = document.createElement('div');
        holder.innerHTML = html.trim();
        const row = holder.firstElementChild;
        container.appendChild(row);

        // "Same as first row" mirrors the primary asset + category.
        if (fromLast || sameAsFirst?.checked) {
            const source = container.querySelectorAll('.trx-row');
            const src = fromLast ? source[source.length - 2] : source[0];
            const dst = source[source.length - 1];
            if (src && dst) {
                ['type', 'asset_id', 'category_id'].forEach(function (name) {
                    const s = src.querySelector('[name$="[' + name + ']"]');
                    const d = dst.querySelector('[name$="[' + name + ']"]');
                    if (s && d) d.value = s.value;
                });
            }
        }

        syncType(row);
        renumber();
    }

    document.getElementById('add-row')?.addEventListener('click', function () { addRow(false); });
    document.getElementById('clone-row')?.addEventListener('click', function () { addRow(true); });

    container.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-remove-row]');
        if (!btn) return;
        btn.closest('.trx-row').remove();
        renumber();
    });

    container.addEventListener('change', function (e) {
        if (!e.target.matches('[name$="[type]"]')) return;
        syncType(e.target.closest('.trx-row'));
    });

    sameAsFirst?.addEventListener('change', function () {
        const rows = container.querySelectorAll('.trx-row');
        if (!rows.length) return;
        const first = rows[0];
        const a = first.querySelector('[name$="[asset_id]"]');
        const c = first.querySelector('[name$="[category_id]"]');

        rows.forEach(function (row) {
            if (sameAsFirst.checked) {
                const ra = row.querySelector('[name$="[asset_id]"]');
                const rc = row.querySelector('[name$="[category_id]"]');
                if (ra && a) ra.value = a.value;
                if (rc && c) rc.value = c.value;
            }
        });
    });

    container.querySelectorAll('.trx-row').forEach(syncType);
    renumber();
});
</script>
@endpush
