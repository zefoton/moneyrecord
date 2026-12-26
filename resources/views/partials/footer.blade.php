<footer class="app-footer">
    <div class="footer-links">
        <a href="{{ route('help.index') }}">Bantuan</a>
        <span aria-hidden="true">·</span>
        <a href="{{ route('changelog') }}">Changelog Web</a>
        <span aria-hidden="true">·</span>
        <a href="{{ route('mobile.changelog') }}">Changelog Mobile</a>
        <span aria-hidden="true">·</span>
        <a href="{{ route('legal.terms') }}">Syarat &amp; Ketentuan</a>
        <span aria-hidden="true">·</span>
        <a href="{{ route('legal.privacy') }}">Kebijakan Privasi</a>
        <span aria-hidden="true">·</span>
        <a href="https://zefoton.com/donate-id" target="_blank" rel="noopener noreferrer">Donasi</a>
    </div>
    <p class="footer-copy">&copy; {{ now()->year }} Money Record by Zefoton Technologies - Open Source Financial Manager.</p>
</footer>