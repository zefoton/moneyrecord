@extends('layouts.app')

@section('title', 'Kategori')
@section('page-title', 'Kategori')
@section('page-subtitle', 'Kelompokkan transaksi supaya mudah dianalisis')

@section('content')
    @php
        // Modul 3 icon library (FontAwesome subset) + palette for custom categories.
        $catIcons = [
            'income'  => ['fa-solid fa-sack-dollar', 'fa-solid fa-hand-holding-dollar', 'fa-solid fa-coins', 'fa-solid fa-gift', 'fa-solid fa-store', 'fa-solid fa-briefcase', 'fa-solid fa-money-bill-trend-up', 'fa-solid fa-building-columns', 'fa-solid fa-chart-line', 'fa-solid fa-wallet'],
            'expense' => ['fa-solid fa-utensils', 'fa-solid fa-cart-shopping', 'fa-solid fa-house', 'fa-solid fa-car', 'fa-solid fa-truck-fast', 'fa-solid fa-file-invoice', 'fa-solid fa-gas-pump', 'fa-solid fa-phone', 'fa-solid fa-shirt', 'fa-solid fa-plane', 'fa-solid fa-graduation-cap', 'fa-solid fa-heart-pulse', 'fa-solid fa-lightbulb', 'fa-solid fa-gamepad', 'fa-solid fa-film', 'fa-solid fa-baby', 'fa-solid fa-dog', 'fa-solid fa-basket-shopping', 'fa-solid fa-scissors', 'fa-solid fa-wrench'],
        ];
        $catColors = ['#10b981', '#f59e0b', '#3b82f6', '#f97316', '#8b5cf6', '#ef4444', '#06b6d4', '#ec4899'];
    @endphp

    <div class="flex items-center justify-between gap-3 mb-4 flex-wrap">
        <span class="badge badge-brand">
            {{ $income->count() + $expense->count() }} kategori
        </span>
        <button type="button" class="btn btn-primary btn-sm" data-open-modal="category-create">
            <i class="fa-solid fa-plus" aria-hidden="true"></i> Tambah Kategori
        </button>
    </div>

    <div class="grid-2">
        @foreach ([['Pemasukan', $income, 'income', 'fa-solid fa-arrow-trend-up'], ['Pengeluaran', $expense, 'expense', 'fa-solid fa-arrow-trend-down']] as [$title, $list, $type, $icon])
            <div class="card">
                <div class="card-head">
                    <h2 class="font-semibold">
                        <i class="{{ $icon }} text-muted" aria-hidden="true"></i> {{ $title }}
                    </h2>
                    <span class="badge {{ $type === 'income' ? 'badge-income' : 'badge-expense' }}">
                        {{ $list->count() }}
                    </span>
                </div>

                <div class="card-body">
                    @if ($list->isEmpty())
                        <p class="text-muted text-sm">Belum ada kategori {{ strtolower($title) }}.</p>
                    @else
                        <ul class="grid-2 list-flush">
                            @foreach ($list as $cat)
                                <li class="card card-pad no-shadow" data-cat-row
                                    data-cat-id="{{ $cat->id }}"
                                    data-cat-name="{{ $cat->name }}"
                                    data-cat-type="{{ $cat->type }}"
                                    data-cat-icon="{{ $cat->icon }}"
                                    data-cat-color="{{ $cat->color }}"
                                    data-cat-usage="{{ $cat->transactions_count ?? $cat->transactions()->count() }}">
                                    <div class="flex items-center gap-2">
                                        <span class="cat-chip cc-{{ str_replace('#', '', $cat->color) }}" data-cat-chip>
                                            <i class="{{ $cat->icon ?: ($cat->type === 'income' ? 'fa-solid fa-coins' : 'fa-solid fa-cart-shopping') }}" aria-hidden="true"></i>
                                        </span>
                                        <span class="flex-1 truncate font-semibold">{{ $cat->name }}</span>
                                        <button type="button" class="btn btn-ghost btn-icon btn-sm"
                                                data-edit-cat aria-label="Edit {{ $cat->name }}">
                                            <i class="fa-solid fa-pen" aria-hidden="true"></i>
                                        </button>
                                        <form method="POST" action="{{ route('categories.destroy', $cat) }}"
                                              data-confirm="Hapus kategori &quot;{{ $cat->name }}&quot;? Transaksi terkait tidak akan terhapus, hanya kehilangan kategori."
                                              data-confirm-title="Hapus kategori"
                                              data-confirm-text="Ya, hapus"
                                              data-confirm-danger="true">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-ghost btn-icon btn-sm text-expense"
                                                    aria-label="Hapus {{ $cat->name }}">
                                                <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    </div>
                                    <p class="text-xs text-subtle">
                                        {{ $cat->transactions_count ?? $cat->transactions()->count() }} transaksi
                                    </p>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    {{-- create --}}
    <div class="modal-backdrop" id="category-create" hidden>
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="cat-create-title">
            <div class="modal-head">
                <h2 class="font-semibold" id="cat-create-title">Tambah Kategori</h2>
                <button type="button" class="btn btn-ghost btn-icon btn-sm" data-close-modal aria-label="Tutup">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>
            <form method="POST" action="{{ route('categories.store') }}">
                @csrf
                <div class="modal-body">
                    <div class="field">
                        <label class="label" for="cat-name">Nama <span class="req">*</span></label>
                        <input type="text" id="cat-name" name="name" class="input" required maxlength="100"
                               placeholder="Contoh: Sewa Rumah">
                    </div>
                    <div class="field mb-0">
                        <label class="label" for="cat-type">Jenis <span class="req">*</span></label>
                        <select id="cat-type" name="type" class="select" required data-cat-switch-type>
                            <option value="expense">Pengeluaran</option>
                            <option value="income">Pemasukan</option>
                        </select>
                    </div>

                    <div class="field mb-0 mt-3">
                        <label class="label">Ikon</label>
                        <input type="hidden" name="icon" data-cat-icon-input value="fa-solid fa-cart-shopping">
                        <div class="cat-icon-grid" data-cat-icon-grid></div>
                        <p class="field-hint">Pilih ikon yang mewakili kategori ini.</p>
                    </div>

                    <div class="field mb-0 mt-3">
                        <label class="label">Warna</label>
                        <input type="hidden" name="color" data-cat-color-input value="#f97316">
                        <div class="cat-swatches">
                            @foreach ($catColors as $c)
                                <button type="button" class="cat-swatch cc-{{ str_replace('#', '', $c) }}" data-color="{{ $c }}"
                                        aria-label="Warna {{ $c }}" data-cat-swatch></button>
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="modal-foot">
                    <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- edit (populated by JS) --}}
    <div class="modal-backdrop" id="category-edit" hidden>
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="cat-edit-title">
            <div class="modal-head">
                <h2 class="font-semibold" id="cat-edit-title">Edit Kategori</h2>
                <button type="button" class="btn btn-ghost btn-icon btn-sm" data-close-modal aria-label="Tutup">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>
            <form method="POST" id="category-edit-form">
                @csrf @method('PUT')
                <div class="modal-body">
                    <div class="field">
                        <label class="label" for="cat-edit-name">Nama <span class="req">*</span></label>
                        <input type="text" id="cat-edit-name" name="name" class="input" required maxlength="100">
                    </div>
                    <div class="field mb-0">
                        <label class="label" for="cat-edit-type">Jenis <span class="req">*</span></label>
                        <select id="cat-edit-type" name="type" class="select" required data-cat-switch-type>
                            <option value="expense">Pengeluaran</option>
                            <option value="income">Pemasukan</option>
                        </select>
                    </div>

                    <div class="field mb-0 mt-3">
                        <label class="label">Ikon</label>
                        <input type="hidden" name="icon" data-cat-icon-input value="fa-solid fa-cart-shopping">
                        <div class="cat-icon-grid" data-cat-icon-grid></div>
                    </div>

                    <div class="field mb-0 mt-3">
                        <label class="label">Warna</label>
                        <input type="hidden" name="color" data-cat-color-input value="#f97316">
                        <div class="cat-swatches">
                            @foreach ($catColors as $c)
                                <button type="button" class="cat-swatch cc-{{ str_replace('#', '', $c) }}" data-color="{{ $c }}"
                                        aria-label="Warna {{ $c }}" data-cat-swatch></button>
                            @endforeach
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
    const ICONS = {
        income: @json($catIcons['income']),
        expense: @json($catIcons['expense'])
    };
    const COLORS = @json($catColors);

    // Rows carry their colour server-side as a cc-hex class (see app.css),
    // so the chip never needs JS. Writing el.style.background here is blocked
    // by the nonce-only style-src.

    const I = document.createElement.bind(document);

    function iconButtons(container, icons, opts) {
        container.innerHTML = '';
        icons.forEach(function (name) {
            const b = I('button');
            b.type = 'button';
            b.className = 'cat-icon-option' + (name === (opts && opts.active) ? ' is-active' : '');
            b.dataset.icon = name;
            b.setAttribute('aria-label', name);
            b.setAttribute('title', name);
            const i = I('i');
            i.className = name;
            i.setAttribute('aria-hidden', 'true');
            b.appendChild(i);
            container.appendChild(b);
        });
    }

    function paintSwatches(scope, activeColor) {
        scope.querySelectorAll('[data-cat-swatch]').forEach(function (s) {
            s.classList.toggle('is-active', s.dataset.color === activeColor);
        });
    }

    function refreshModalState(modal) {
        const grid = modal.querySelector('[data-cat-icon-grid]');
        const typeSel = modal.querySelector('[data-cat-switch-type]');
        const iconInput = modal.querySelector('[data-cat-icon-input]');
        const colorInput = modal.querySelector('[data-cat-color-input]');
        iconButtons(grid, ICONS[typeSel.value] || ICONS.expense, { active: iconInput.value });
        paintSwatches(modal, colorInput.value);
    }

    function wireModal(modal) {
        if (!modal || modal.dataset.wired === '1') return;
        modal.dataset.wired = '1';

        const grid = modal.querySelector('[data-cat-icon-grid]');
        const typeSel = modal.querySelector('[data-cat-switch-type]');
        const iconInput = modal.querySelector('[data-cat-icon-input]');
        const colorInput = modal.querySelector('[data-cat-color-input]');

        grid.addEventListener('click', function (e) {
            const b = e.target.closest('[data-icon]');
            if (!b) return;
            grid.querySelectorAll('[data-icon]').forEach(function (x) { x.classList.remove('is-active'); });
            b.classList.add('is-active');
            iconInput.value = b.dataset.icon;
        });

        modal.addEventListener('click', function (e) {
            const s = e.target.closest('[data-cat-swatch]');
            if (!s) return;
            modal.querySelectorAll('[data-cat-swatch]').forEach(function (x) { x.classList.remove('is-active'); });
            s.classList.add('is-active');
            colorInput.value = s.dataset.color;
        });

        typeSel.addEventListener('change', function () {
            const first = ICONS[typeSel.value] && ICONS[typeSel.value][0];
            if (first) iconInput.value = first;
            refreshModalState(modal);
        });

        refreshModalState(modal);
    }

    const create = document.getElementById('category-create');
    const edit = document.getElementById('category-edit');
    if (create) wireModal(create);
    if (edit) wireModal(edit);

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-edit-cat]');
        if (!btn) return;

        const row = btn.closest('[data-cat-row]');
        const modal = document.getElementById('category-edit');

        modal.querySelector('#category-edit-form').action = '/kategori/' + row.dataset.catId;
        modal.querySelector('#cat-edit-name').value = row.dataset.catName || '';
        modal.querySelector('#cat-edit-type').value = row.dataset.catType || 'expense';

        const iconInput = modal.querySelector('[data-cat-icon-input]');
        const colorInput = modal.querySelector('[data-cat-color-input]');
        iconInput.value = row.dataset.catIcon || (ICONS[row.dataset.catType] || ICONS.expense)[0];
        colorInput.value = row.dataset.catColor || COLORS[0];

        refreshModalState(modal);

        window.MoneyRecord.openModal(modal);
    });
});
</script>
@endpush
