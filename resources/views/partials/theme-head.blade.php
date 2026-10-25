{{-- Theme boot: apply the persisted dark/light preference before the design
     CSS paints, so a user never sees a theme flash. Default is light;
     switching happens in app.js (initTheme), which persists to localStorage under key "mr-theme". --}}
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
try {
    if (localStorage.getItem('mr-theme') === 'dark') {
        document.documentElement.dataset.theme = 'dark';
    } else {
        document.documentElement.dataset.theme = 'light';
    }
} catch (e) {}
</script>
