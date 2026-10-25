@extends('layouts.app')

@section('title', 'Catat Bersama')
@section('page-title', 'Catat Bersama')
@section('page-subtitle', 'Kolaborasi kelola keuangan, kas, dan anggaran bersama keluarga, pasangan, tim, atau teman.')

@section('content')

<div class="flex items-center justify-between gap-3 mb-4 flex-wrap">
    <div class="flex items-center gap-2">
        <span class="badge badge-brand">{{ $books->count() }} Catatan Bersama</span>
        <span class="text-sm text-muted">Pilih catatan bersama untuk mulai mencatat.</span>
    </div>
    <button type="button" class="btn btn-primary btn-sm" data-open-modal="shared-create-modal">
        <i class="fa-solid fa-plus" aria-hidden="true"></i> Buat Catat Bersama Baru
    </button>
</div>

@if(isset($pendingInvitations) && $pendingInvitations->isNotEmpty())
    <div class="card card-pad mb-4" style="border-color: rgba(249, 115, 22, 0.4); background: rgba(249, 115, 22, 0.05);">
        <div class="flex items-center gap-2 mb-3">
            <span class="stat-icon stat-icon-sm stat-icon-brand"><i class="fa-solid fa-envelope-open-text" aria-hidden="true"></i></span>
            <div>
                <h2 class="font-semibold text-sm m-0">Undangan Bergabung Catat Bersama</h2>
                <p class="text-xs text-muted m-0">Pengguna lain mengundang Anda untuk bergabung ke buku kas bersama berikut:</p>
            </div>
        </div>
        <div class="grid-2 gap-3">
            @foreach($pendingInvitations as $inv)
                <div class="card card-pad border border-border flex flex-col justify-between" style="background: var(--surface);">
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <span class="font-bold text-base text-brand">{{ $inv->book?->name ?? 'Catat Bersama' }}</span>
                            <span class="badge badge-neutral text-xs">Undangan</span>
                        </div>
                        @if($inv->book?->description)
                            <p class="text-xs text-muted mb-2">{{ $inv->book->description }}</p>
                        @endif
                        <p class="text-xs text-muted mb-3">
                            Diundang oleh <strong class="text-foreground">{{ $inv->inviter?->nama_lengkap ?? $inv->inviter?->username }}</strong> (@<span>{{ $inv->inviter?->username }}</span>)
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <form method="POST" action="{{ route('shared.invitation.accept', $inv->id) }}" class="flex-1 m-0">
                            @csrf
                            <button type="submit" class="btn btn-primary btn-sm w-full py-1.5 text-xs justify-center">
                                <i class="fa-solid fa-check mr-1"></i> Setujui & Gabung
                            </button>
                        </form>
                        <form method="POST" action="{{ route('shared.invitation.reject', $inv->id) }}" class="flex-1 m-0">
                            @csrf
                            <button type="submit" class="btn btn-ghost btn-sm w-full py-1.5 text-xs text-expense justify-center hover:bg-danger/10">
                                <i class="fa-solid fa-xmark mr-1"></i> Tolak
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endif

@if ($books->isEmpty())
    <div class="card card-pad">
        <div class="empty">
            <span class="empty-icon"><i class="fa-solid fa-users-rectangle" aria-hidden="true"></i></span>
            <p class="empty-title">Belum Ada Catatan Bersama</p>
            <p class="empty-text">
                Buat catatan bersama baru dan undang pengguna lain dengan mencari username mereka. Kamu bisa mengelola kas bersama, mencatat pengeluaran grup, dan melihat analisis bersama secara real-time.
            </p>
            <button type="button" class="btn btn-primary btn-sm" data-open-modal="shared-create-modal">
                <i class="fa-solid fa-plus" aria-hidden="true"></i> Buat Catat Bersama Pertama
            </button>
        </div>
    </div>
@else
    <div class="grid-2 mb-4">
        @foreach ($books as $item)
            @php
                $saldo = (float) $item->assets->sum('balance');
                $isOwner = $item->owner_id === auth()->id();
            @endphp
            <div class="card card-hover flex flex-col justify-between">
                <div class="card-head">
                    <div class="flex items-center gap-3 min-0">
                        <span class="stat-icon stat-icon-brand text-lg">
                            <i class="{{ $item->icon }}" aria-hidden="true"></i>
                        </span>
                        <div class="min-0">
                            <h2 class="font-semibold text-base truncate m-0">{{ $item->name }}</h2>
                            <p class="text-xs text-muted m-0 mt-1">
                                Dibuat oleh {{ $isOwner ? 'Kamu (Pemilik)' : $item->owner?->nama_lengkap }}
                            </p>
                        </div>
                    </div>
                    <span class="badge {{ $isOwner ? 'badge-brand' : 'badge-neutral' }}">
                        {{ $isOwner ? 'Pemilik' : 'Anggota' }}
                    </span>
                </div>

                <div class="card-body">
                    <p class="text-sm text-muted mb-4">
                        {{ $item->description ?: 'Buku catatan keuangan bersama.' }}
                    </p>

                    <div class="grid-2 mb-4">
                        <div class="card card-pad no-shadow">
                            <span class="text-xs text-muted font-semibold">Total Kas Bersama</span>
                            <p class="amount text-lg font-bold mt-1 mb-0">{{ \App\Support\Money::rupiah($saldo) }}</p>
                        </div>
                        <div class="card card-pad no-shadow">
                            <span class="text-xs text-muted font-semibold">Kolaborator</span>
                            <p class="text-lg font-bold mt-1 mb-0">
                                <i class="fa-solid fa-user-group text-sm text-muted" aria-hidden="true"></i>
                                {{ $item->members_count }} Pengguna
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-xs text-muted pt-2 border-t">
                        <span><i class="fa-solid fa-receipt" aria-hidden="true"></i> {{ $item->transactions_count }} transaksi</span>
                        <span><i class="fa-solid fa-wallet" aria-hidden="true"></i> {{ $item->assets->count() }} aset kas</span>
                    </div>
                </div>

                <div class="card-foot flex items-center justify-between gap-2">
                    <a href="{{ route('shared.show', $item) }}" class="btn btn-primary btn-sm flex-1">
                        <span>Buka Catatan Bersama</span>
                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </a>
                    <a href="{{ route('shared.members', $item) }}" class="btn btn-secondary btn-sm" title="Kelola Anggota" aria-label="Kelola Anggota">
                        <i class="fa-solid fa-user-gear" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
        @endforeach
    </div>
@endif

{{-- ---------- Modal: Buat Catatan Bersama Baru ---------- --}}
<div class="modal-backdrop" id="shared-create-modal" hidden>
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="shared-create-title">
        <div class="modal-head">
            <h2 class="font-semibold" id="shared-create-title">Buat Catat Bersama Baru</h2>
            <button type="button" class="btn btn-ghost btn-icon btn-sm" data-close-modal aria-label="Tutup">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>
        <form method="POST" action="{{ route('shared.store') }}">
            @csrf
            <div class="modal-body">
                <div class="field">
                    <label class="label" for="shared_name">Nama Catatan Bersama <span class="text-expense">*</span></label>
                    <input type="text" id="shared_name" name="name" class="input"
                           placeholder="Contoh: Keuangan Rumah Tangga, Kas Usaha, Kas Kosan" required>
                </div>

                <div class="field">
                    <label class="label" for="shared_description">Deskripsi / Catatan</label>
                    <textarea id="shared_description" name="description" class="input" rows="2"
                              placeholder="Keterangan singkat tentang peruntukan kas bersama ini"></textarea>
                </div>

                <div class="field">
                    <label class="label" for="shared_members">Undang Anggota (Cari Username)</label>
                    <div class="user-search-wrap">
                        <input type="text" id="shared_members" name="members" class="input"
                               placeholder="Ketik username, pisahkan dengan koma (contoh: budi, siti, andi)"
                               autocomplete="off">
                        <div id="shared-create-user-dropdown" class="user-search-dropdown" hidden></div>
                    </div>
                    <p class="text-xs text-muted mt-1">
                        Ketik nama atau username untuk mencari akun anggota secara otomatis.
                    </p>
                </div>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-check" aria-hidden="true"></i> Buat & Buka Catatan
                </button>
            </div>
        </form>
    </div>
</div>

@endsection

@push('scripts')
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('shared_members');
    const dropdown = document.getElementById('shared-create-user-dropdown');
    if (!input || !dropdown) return;

    let timeout = null;

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    function hideDropdown() {
        dropdown.hidden = true;
        dropdown.innerHTML = '';
    }

    input.addEventListener('input', function () {
        clearTimeout(timeout);
        const val = input.value;
        const parts = val.split(',');
        const lastPart = (parts[parts.length - 1] || '').trim();

        if (lastPart.length < 1) {
            hideDropdown();
            return;
        }

        timeout = setTimeout(function () {
            fetch('{{ route('shared.search-users') }}?q=' + encodeURIComponent(lastPart), {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(res => res.json())
            .then(users => {
                if (!Array.isArray(users) || users.length === 0) {
                    dropdown.innerHTML = '<div class="user-search-empty"><i class="fa-solid fa-circle-question mr-1" aria-hidden="true"></i> Pengguna tidak ditemukan</div>';
                    dropdown.hidden = false;
                    return;
                }

                dropdown.innerHTML = users.map(u => `
                    <div class="user-search-item" data-username="${escapeHtml(u.username)}">
                        <div>
                            <div class="font-semibold fs-100">${escapeHtml(u.nama_lengkap || u.username)}</div>
                            <div class="text-xs text-muted">@${escapeHtml(u.username)}</div>
                        </div>
                        <span class="badge badge-neutral text-xs">Pilih</span>
                    </div>
                `).join('');
                dropdown.hidden = false;
            })
            .catch(() => hideDropdown());
        }, 200);
    });

    dropdown.addEventListener('click', function (e) {
        const item = e.target.closest('.user-search-item');
        if (item && item.dataset.username) {
            const val = input.value;
            const parts = val.split(',').map(s => s.trim()).filter(Boolean);
            if (parts.length > 0) {
                parts[parts.length - 1] = item.dataset.username;
            } else {
                parts.push(item.dataset.username);
            }
            input.value = parts.join(', ') + ', ';
            hideDropdown();
            input.focus();
        }
    });

    document.addEventListener('click', function (e) {
        if (!input.contains(e.target) && !dropdown.contains(e.target)) {
            hideDropdown();
        }
    });

    input.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            hideDropdown();
        }
    });
});
</script>
@endpush
