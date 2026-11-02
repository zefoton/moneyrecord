{{-- Sub-nav / Context Header untuk Catat Bersama --}}
<div class="card card-pad mb-4">
    <div class="flex items-center justify-between gap-3 flex-wrap">
        <div class="flex items-center gap-3">
            <span class="stat-icon stat-icon-brand text-xl">
                <i class="{{ $book->icon }}" aria-hidden="true"></i>
            </span>
            <div>
                <div class="flex items-center gap-2">
                    <h1 class="text-xl font-bold m-0">{{ $book->name }}</h1>
                    <span class="badge badge-brand">Catat Bersama</span>
                </div>
                <p class="text-xs text-muted m-0 mt-1">
                    {{ $book->description ?: 'Buku catatan keuangan bersama kolaboratif' }}
                    &middot; {{ $book->members()->count() }} Anggota
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
            <a href="{{ route('shared.index') }}" class="btn btn-secondary btn-sm">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                <span>Ganti Catatan</span>
            </a>
            <a href="{{ route('dashboard') }}" class="btn btn-ghost btn-sm">
                <i class="fa-solid fa-user" aria-hidden="true"></i>
                <span>Keuangan Pribadi</span>
            </a>
        </div>
    </div>

    <div class="flex gap-2 mt-4 flex-wrap border-t pt-3" role="tablist" aria-label="Menu Catat Bersama">
        <a href="{{ route('shared.show', $book) }}"
           class="btn btn-sm {{ request()->routeIs('shared.show') ? 'btn-primary' : 'btn-ghost' }}">
            <i class="fa-solid fa-chart-pie" aria-hidden="true"></i> Ringkasan
        </a>
        <a href="{{ route('shared.transactions', $book) }}"
           class="btn btn-sm {{ request()->routeIs('shared.transactions') ? 'btn-primary' : 'btn-ghost' }}">
            <i class="fa-solid fa-arrow-right-arrow-left" aria-hidden="true"></i> Transaksi
        </a>
        <a href="{{ route('shared.assets', $book) }}"
           class="btn btn-sm {{ request()->routeIs('shared.assets') ? 'btn-primary' : 'btn-ghost' }}">
            <i class="fa-solid fa-wallet" aria-hidden="true"></i> Kas & Aset
        </a>
        <a href="{{ route('shared.analysis', $book) }}"
           class="btn btn-sm {{ request()->routeIs('shared.analysis') ? 'btn-primary' : 'btn-ghost' }}">
            <i class="fa-solid fa-chart-line" aria-hidden="true"></i> Analisis
        </a>
        <a href="{{ route('shared.members', $book) }}"
           class="btn btn-sm {{ request()->routeIs('shared.members') ? 'btn-primary' : 'btn-ghost' }}">
            <i class="fa-solid fa-user-group" aria-hidden="true"></i> Anggota ({{ $book->members()->count() }})
        </a>
        <a href="{{ route('shared.settings', $book) }}"
           class="btn btn-sm {{ request()->routeIs('shared.settings') ? 'btn-primary' : 'btn-ghost' }}">
            <i class="fa-solid fa-gear" aria-hidden="true"></i> Pengaturan
        </a>
    </div>
</div>
