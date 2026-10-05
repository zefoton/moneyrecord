@extends('layouts.app')

@section('title', 'Kontak')
@section('page-title', 'Kontak')
@section('page-subtitle', 'Orang yang kamu pinjam atau pinjamkan uang')

@section('content')
    <div class="stat-grid mb-4">
        <div class="stat" style="--stat-accent: var(--income); --stat-icon-bg: var(--income-bg)">
            <div class="stat-label">
                <span class="stat-icon"><i class="fa-solid fa-hand-holding-dollar" aria-hidden="true"></i></span>
                Total Piutang
            </div>
            <p class="stat-value amount-income">{{ \App\Support\Money::rupiah($totalPiutang) }}</p>
        </div>
        <div class="stat" style="--stat-accent: var(--expense); --stat-icon-bg: var(--expense-bg)">
            <div class="stat-label">
                <span class="stat-icon"><i class="fa-solid fa-handshake" aria-hidden="true"></i></span>
                Total Hutang
            </div>
            <p class="stat-value amount-expense">{{ \App\Support\Money::rupiah($totalHutang) }}</p>
        </div>
        <div class="stat" style="--stat-accent: var(--brand-600)">
            <div class="stat-label">
                <span class="stat-icon"><i class="fa-solid fa-address-book" aria-hidden="true"></i></span>
                Kontak
            </div>
            <p class="stat-value">{{ $contacts->count() }}</p>
        </div>
    </div>

    <div class="flex items-center justify-between gap-3 mb-4 flex-wrap">
        <p class="text-sm text-muted">
            Kontak memudahkan mengisi data peminjam atau peminjam, dan menautkan catatan utang piutang.
        </p>
        <button type="button" class="btn btn-primary btn-sm" data-open-modal="contact-create">
            <i class="fa-solid fa-plus" aria-hidden="true"></i> Tambah Kontak
        </button>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="font-semibold">Daftar Kontak</h2></div>

        @if ($contacts->isEmpty())
            <div class="empty">
                <span class="empty-icon"><i class="fa-solid fa-address-book" aria-hidden="true"></i></span>
                <p class="empty-title">Belum ada kontak</p>
                <p class="empty-text">
                    Tambahkan orang yang sering kamu pinjam atau pinjamkan uang.
                </p>
                <button type="button" class="btn btn-primary btn-sm" data-open-modal="contact-create">
                    Tambah Kontak Pertama
                </button>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <caption class="sr-only">Daftar kontak</caption>
                    <thead>
                        <tr>
                            <th scope="col">Nama</th>
                            <th scope="col">Kontak</th>
                            <th scope="col" class="num">Catatan</th>
                            <th scope="col" class="actions">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($contacts as $c)
                            <tr data-contact-row
                                data-contact-id="{{ $c->id }}"
                                data-contact-name="{{ $c->name }}"
                                data-contact-phone="{{ $c->phone }}"
                                data-contact-email="{{ $c->email }}"
                                data-contact-notes="{{ $c->notes }}">
                                <td>
                                    <div class="font-semibold">{{ $c->name }}</div>
                                    @if ($c->notes)
                                        <div class="text-xs text-subtle truncate" style="max-width:220px">{{ $c->notes }}</div>
                                    @endif
                                </td>
                                <td class="text-sm">
                                    @if ($c->phone)<div>{{ $c->phone }}</div>@endif
                                    @if ($c->email)<div class="text-xs text-muted">{{ $c->email }}</div>@endif
                                    @if (! $c->phone && ! $c->email)<span class="text-subtle">—</span>@endif
                                </td>
                                <td class="num">
                                    @if ($c->debts_count > 0)
                                        <span class="badge badge-brand">{{ $c->debts_count }} catatan</span>
                                    @else
                                        <span class="text-subtle">—</span>
                                    @endif
                                </td>
                                <td class="actions">
                                    <button type="button" class="btn btn-ghost btn-icon btn-sm"
                                            data-edit-contact aria-label="Edit {{ $c->name }}">
                                        <i class="fa-solid fa-pen" aria-hidden="true"></i>
                                    </button>
                                    <form method="POST" action="{{ route('contacts.destroy', $c) }}"
                                          data-confirm="Hapus kontak &quot;{{ $c->name }}&quot;? Catatan utang piutang yang terkait tidak akan terhapus."
                                          data-confirm-title="Hapus kontak"
                                          data-confirm-text="Ya, hapus"
                                          data-confirm-danger="true">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-ghost btn-icon btn-sm"
                                                aria-label="Hapus {{ $c->name }}" style="color:var(--expense)">
                                            <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    @include('pages.partials.contact-modal', ['contact' => null, 'id' => 'contact-create', 'action' => route('contacts.store'), 'title' => 'Tambah Kontak'])

    <div class="modal-backdrop" id="contact-edit" hidden>
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="contact-edit-title">
            <div class="modal-head">
                <h2 class="font-semibold" id="contact-edit-title">Edit Kontak</h2>
                <button type="button" class="btn btn-ghost btn-icon btn-sm" data-close-modal aria-label="Tutup">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>
            <form method="POST" id="contact-edit-form">
                @csrf @method('PUT')
                <div class="modal-body">
                    <div class="field">
                        <label class="label" for="ce-name">Nama <span class="req">*</span></label>
                        <input type="text" id="ce-name" name="name" class="input" required maxlength="100">
                    </div>
                    <div class="field">
                        <label class="label" for="ce-phone">Telepon / WhatsApp</label>
                        <input type="tel" id="ce-phone" name="phone" class="input" maxlength="20" placeholder="0812xxxxxxxx">
                    </div>
                    <div class="field">
                        <label class="label" for="ce-email">Email</label>
                        <input type="email" id="ce-email" name="email" class="input" maxlength="100">
                    </div>
                    <div class="field" style="margin-bottom:0">
                        <label class="label" for="ce-notes">Catatan</label>
                        <textarea id="ce-notes" name="notes" class="textarea" rows="3" maxlength="1000"></textarea>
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
        const btn = e.target.closest('[data-edit-contact]');
        if (!btn) return;

        const row = btn.closest('[data-contact-row]');
        const modal = document.getElementById('contact-edit');

        modal.querySelector('#contact-edit-form').action = '/kontak/' + row.dataset.contactId;
        modal.querySelector('#ce-name').value = row.dataset.contactName || '';
        modal.querySelector('#ce-phone').value = row.dataset.contactPhone || '';
        modal.querySelector('#ce-email').value = row.dataset.contactEmail || '';
        modal.querySelector('#ce-notes').value = row.dataset.contactNotes || '';

        window.MoneyRecord.openModal(modal);
    });
});
</script>
@endpush
