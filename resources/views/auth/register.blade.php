@extends('layouts.guest')

@section('title', 'Daftar · Money Record')

@section('content')
    <div class="guest-head">
        <h1 class="guest-title">Buat akun gratis</h1>
        <p class="guest-subtitle">Mulai mencatat keuanganmu dalam satu menit.</p>
    </div>

    <div class="card card-pad">
        <form method="POST" action="{{ route('register.store') }}" novalidate>
            @csrf

            @if ($errors->any())
                <div class="alert alert-error mb-4" role="alert">
                    <i class="fa-solid fa-circle-exclamation alert-icon" aria-hidden="true"></i>
                    <div>
                        <strong>Periksa kembali isianmu:</strong>
                        <ul class="mt-2" style="padding-inline-start:18px;list-style:disc">
                            @foreach ($errors->all() as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            <div class="field">
                <label class="label" for="nama_lengkap">Nama Lengkap <span class="req">*</span></label>
                <input type="text" id="nama_lengkap" name="nama_lengkap" class="input"
                       value="{{ old('nama_lengkap') }}" required autocomplete="name" maxlength="50"
                       @error('nama_lengkap') is-invalid @enderror>
                @error('nama_lengkap')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div class="field">
                <label class="label" for="username">Username <span class="req">*</span></label>
                <input type="text" id="username" name="username" class="input"
                       value="{{ old('username') }}" required autocomplete="username"
                       pattern="[a-zA-Z0-9_.\-]{3,50}" maxlength="50"
                       @error('username') is-invalid @enderror>
                @error('username')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div class="field">
                <label class="label" for="email">Email <span class="req">*</span></label>
                <input type="email" id="email" name="email" class="input"
                       value="{{ old('email') }}" required autocomplete="email" maxlength="100"
                       @error('email') is-invalid @enderror>
                @error('email')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div class="field">
                <label class="label" for="no_tlpn">Nomor WhatsApp <span class="text-muted">(opsional)</span></label>
                <input type="tel" id="no_tlpn" name="no_tlpn" class="input"
                       value="{{ old('no_tlpn') }}" autocomplete="tel" maxlength="20"
                       placeholder="0812xxxxxxxx"
                       @error('no_tlpn') is-invalid @enderror>
                @error('no_tlpn')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div class="field">
                <label class="label" for="password">Password <span class="req">*</span></label>
                <div class="input-group">
                    <input type="password" id="password" name="password" class="input"
                           required autocomplete="new-password" minlength="8"
                           @error('password') is-invalid @enderror>
                    <button type="button" class="input-affix" data-toggle-password="password"
                            aria-label="Tampilkan password" style="cursor:pointer">
                        <i class="fa-solid fa-eye" aria-hidden="true"></i>
                    </button>
                </div>

                {{-- client-side strength hint; the server enforces its own rules --}}
                <div class="pw-strength" id="pw-strength" hidden>
                    <div class="pw-bars">
                        <span class="pw-bar"></span><span class="pw-bar"></span>
                        <span class="pw-bar"></span><span class="pw-bar"></span>
                    </div>
                    <p class="pw-label" aria-live="polite"></p>
                </div>
                @error('password')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div class="field">
                <label class="label" for="password_confirmation">Konfirmasi Password <span class="req">*</span></label>
                <div class="input-group">
                    <input type="password" id="password_confirmation" name="password_confirmation" class="input"
                           required autocomplete="new-password" minlength="8">
                    <button type="button" class="input-affix" data-toggle-password="password_confirmation"
                            aria-label="Tampilkan konfirmasi password" style="cursor:pointer">
                        <i class="fa-solid fa-eye" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            <div class="field">
                <label class="checkbox">
                    <input type="checkbox" name="agree_terms" value="1" required
                           @checked(old('agree_terms')) @error('agree_terms') is-invalid @enderror>
                    <span class="text-sm">
                        Saya menyetujui
                        <a href="{{ route('legal.terms') }}" target="_blank" rel="noopener">Syarat &amp; Ketentuan</a>
                        dan
                        <a href="{{ route('legal.privacy') }}" target="_blank" rel="noopener">Kebijakan Privasi</a>.
                    </span>
                </label>
                @error('agree_terms')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            @if (config('services.turnstile.site_key'))
                <div class="mb-4" data-sitekey="{{ config('services.turnstile.site_key') }}"></div>
                <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
            @endif

            <button type="submit" class="btn btn-primary btn-lg btn-block">Buat akun</button>

            <div class="auth-divider">atau</div>

            <a href="{{ route('login') }}" class="btn btn-secondary btn-block">Sudah punya akun</a>
        </form>
    </div>
@endsection

@push('scripts')
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
document.addEventListener('DOMContentLoaded', function () {
    // Password visibility toggles
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-toggle-password]');
        if (!btn) return;
        var input = document.getElementById(btn.dataset.togglePassword);
        if (!input) return;
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.innerHTML = '<i class="fa-solid ' + (show ? 'fa-eye-slash' : 'fa-eye') + '" aria-hidden="true"></i>';
        btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
    });

    // Strength meter (purely advisory)
    var pw = document.getElementById('password');
    var meter = document.getElementById('pw-strength');
    if (!pw || !meter) return;

    pw.addEventListener('input', function () {
        var v = pw.value;
        meter.hidden = v.length === 0;
        if (!v.length) return;

        var score = 0;
        if (v.length >= 8) score++;
        if (v.length >= 12) score++;
        if (/[a-z]/.test(v) && /[A-Z]/.test(v)) score++;
        if (/\d/.test(v) || /[^a-zA-Z0-9]/.test(v)) score++;

        var bars = meter.querySelectorAll('.pw-bar');
        var label = meter.querySelector('.pw-label');

        bars.forEach(function (b) { b.className = 'pw-bar'; });
        for (var i = 0; i < score; i++) {
            bars[i].className = 'pw-bar ' + (score <= 1 ? 'on-weak' : score <= 3 ? 'on-medium' : 'on-strong');
        }

        label.textContent = score <= 1 ? 'Lemah — tambah panjang atau variasi.'
            : score <= 3 ? 'Cukup — bisa lebih kuat lagi.'
            : 'Kuat. Bagus!';
    });
});
</script>
@endpush
