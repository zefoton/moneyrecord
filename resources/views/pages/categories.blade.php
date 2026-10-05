@extends('layouts.app')

@section('title', 'Kategori')
@section('page-title', 'Kategori')
@section('page-subtitle', 'Kelompokkan transaksi supaya mudah dianalisis')

@section('content')
    <div class="flex items-center justify-between gap-3 mb-4 flex-wrap">
        <span class="badge badge-brand">
            {{ $income->count() + $expense->count() }} kategori
        </span>
        <button type="button" class="btn btn-primary btn-sm" data-open-modal="category-create">
            <i class="fa-solid fa-plus" aria-hidden="true"></i> Tambah Kategori
        </button>
    </div>

    <div class="grid-2">
        @foreach ([['Pemasukan', $income, 'income', 'fa-arrow-trend-up'], ['Pengeluaran', $expense, 'expense', 'fa-arrow-trend-down']] as [$title, $list, $type, $icon])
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
                        <ul class="grid-2" style="gap:8px;list-style:none;padding:0">
                            @foreach ($list as $cat)
                                <li class="card card-pad" style="box-shadow:none" data-cat-row
                                    data-cat-id="{{ $cat->id }}"
                                    data-cat-name="{{ $cat->name }}"
                                    data-cat-type="{{ $cat->type }}"
                                    data-cat-usage="{{ $cat->transactions()->count() }}">
                                    <div class="flex items-center gap-2">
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
                                            <button type="submit" class="btn btn-ghost btn-icon btn-sm"
                                                    aria-label="Hapus {{ $cat->name }}" style="color:var(--expense)">
                                                <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    </div>
                                    <p class="text-xs text-subtle">
                                        {{ $cat->transactions()->count() }} transaksi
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
                    <div class="field" style="margin-bottom:0">
                        <label class="label" for="cat-type">Jenis <span class="req">*</span></label>
                        <select id="cat-type" name="type" class="select" required>
                            <option value="expense">Pengeluaran</option>
                            <option value="income">Pemasukan</option>
                        </select>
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
                    <div class="field" style="margin-bottom:0">
                        <label class="label" for="cat-edit-type">Jenis <span class="req">*</span></label>
                        <select id="cat-edit-type" name="type" class="select" required>
                            <option value="expense">Pengeluaran</option>
                            <option value="income">Pemasukan</option>
                        </select>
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
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-edit-cat]');
        if (!btn) return;

        const row = btn.closest('[data-cat-row]');
        const modal = document.getElementById('category-edit');

        modal.querySelector('#category-edit-form').action = '/kategori/' + row.dataset.catId;
        modal.querySelector('#cat-edit-name').value = row.dataset.catName || '';
        modal.querySelector('#cat-edit-type').value = row.dataset.catType || 'expense';

        window.MoneyRecord.openModal(modal);
    });
});
</script>
@endpush
