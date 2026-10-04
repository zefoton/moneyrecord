{{-- Registers the service worker and the install prompt. --}}
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
if ('serviceWorker' in navigator) {
    window.addEventListener('load', function () {
        navigator.serviceWorker.register('/sw.js', { scope: '/' })
            .catch(function () { /* offline support is a bonus, never fatal */ });
    });
}

// Android: show the native "Install app" prompt when Chrome offers it.
let deferredInstall = null;

window.addEventListener('beforeinstallprompt', function (e) {
    e.preventDefault();
    deferredInstall = e;

    if (sessionStorage.getItem('mr_install_dismissed')) return;

    const bar = document.createElement('div');
    bar.className = 'install-bar';
    bar.innerHTML =
        '<img src="/logo/logo-192.png" alt="" width="34" height="34">' +
        '<div class="flex-1"><strong>Pasang Money Record</strong>' +
        '<span class="d-block text-xs">Buka aplikasi ini langsung dari layar utama.</span></div>' +
        '<button class="btn btn-primary btn-sm" data-install>Pasang</button>' +
        '<button class="btn btn-ghost btn-icon btn-sm" data-dismiss aria-label="Tutup">' +
        '<i class="fa-solid fa-xmark"></i></button>';

    document.body.append(bar);

    bar.querySelector('[data-install]').addEventListener('click', async function () {
        if (!deferredInstall) return;
        deferredInstall.prompt();
        const choice = await deferredInstall.userChoice;
        if (choice.outcome === 'accepted') bar.remove();
    });

    bar.querySelector('[data-dismiss]').addEventListener('click', function () {
        sessionStorage.setItem('mr_install_dismissed', '1');
        bar.remove();
    });
});

// iOS Safari has no install event — show a hint the first time instead.
if (/iPad|iPhone|iPod/.test(navigator.userAgent) && !navigator.standalone) {
    if (!sessionStorage.getItem('mr_ios_hint')) {
        sessionStorage.setItem('mr_ios_hint', '1');
        setTimeout(function () {
            window.MoneyRecord?.toast(
                'Tips: ketuk Bagikan lalu "Add to Home Screen" supaya aplikasi ini bisa dibuka seperti aplikasi biasa.',
                'info', 8000
            );
        }, 4000);
    }
}
</script>
