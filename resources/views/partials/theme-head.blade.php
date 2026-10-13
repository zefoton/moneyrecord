{{-- Theme boot: apply the persisted dark/light preference before the design
     CSS paints, so a light-mode user never sees a dark flash. Default is dark
     (the owner's 07-10-2026 decision); switching happens in app.js
     (initTheme), which persists to localStorage under key "mr-theme". --}}
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
try {
    if (localStorage.getItem('mr-theme') === 'light') {
        document.documentElement.dataset.theme = 'light';
    }
} catch (e) {}
</script>