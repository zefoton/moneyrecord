{{-- Theme boot: Zefoton Design System is dark-first (#101113).
     Users can still toggle light/dark via app.js (localStorage key "mr-theme"). --}}
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
try {
    if (localStorage.getItem('mr-theme') === 'light') {
        document.documentElement.dataset.theme = 'light';
    } else {
        document.documentElement.dataset.theme = 'dark';
    }
} catch (e) {
    document.documentElement.dataset.theme = 'dark';
}
</script>