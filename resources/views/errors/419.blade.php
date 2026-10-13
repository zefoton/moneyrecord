@extends('layouts.guest')

@section('title', 'Sesi kedaluwarsa')

@section('content')
    <div class="text-center">
        <span class="empty-icon icon-centered">
            <i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i>
        </span>

        <h1 class="guest-title mt-4">Sesi kamu sudah berakhir</h1>

        <p class="guest-subtitle">
            Halaman ini terbuka cukup lama sehingga token keamanannya kedaluwarsa.
            Ini bukan error — cukup muat ulang halaman dan ulangi aksimu.
        </p>

        <div class="flex gap-2 justify-center mt-6">
            <a href="{{ url()->current() }}" class="btn btn-primary" id="mr-retry">
                <i class="fa-solid fa-rotate-right" aria-hidden="true"></i>
                Muat ulang halaman
            </a>
            <a href="{{ route('dashboard') }}" class="btn btn-secondary">Ke dashboard</a>
        </div>

        <p class="text-xs text-muted mt-4">
            Kalau masih muncul setelah muat ulang, bersihkan cookie situs ini lalu masuk lagi.
        </p>
    </div>

    <noscript>
        <div class="alert alert-warning mt-4">
            <i class="fa-solid fa-circle-info alert-icon"></i>
            <div>Aktifkan JavaScript atau tekan Ctrl+Shift+R untuk muat ulang penuh.</div>
        </div>
    </noscript>
@endsection

@push('scripts')
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
    // Preserving the intended destination makes "retry" feel seamless.
    document.getElementById('mr-retry')?.addEventListener('click', function (e) {
        e.preventDefault();
        const back = document.referrer;
        // Only follow back links from our own origin.
        try {
            if (back && new URL(back).origin === window.location.origin) {
                window.location.assign(back);
                return;
            }
        } catch (_) { /* fall through */ }
        window.location.reload();
    });
</script>
@endpush
