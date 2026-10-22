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
                        <ul class="mt-2 list-disc">
                            @foreach ($errors->all() as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            <div class="field">
                <label class="label" for="nama_lengkap">Nama Lengkap <span class="req">*</span></label>
                <input type="text" id="nama_lengkap" name="nama_lengkap"
                       class="input @error('nama_lengkap') is-invalid @enderror"
                       value="{{ old('nama_lengkap') }}" required autocomplete="name" maxlength="50">
                @error('nama_lengkap')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div class="field">
                <label class="label" for="username">Username <span class="req">*</span></label>
                <input type="text" id="username" name="username"
                       class="input @error('username') is-invalid @enderror"
                       value="{{ old('username') }}" required autocomplete="username"
                       pattern="[a-z0-9_.\-]{3,50}" maxlength="50"
                       placeholder="contoh: budi_s, budi-99, budi.santoso">
                <p class="field-hint">Hanya boleh huruf kecil (a-z), angka (0-9), serta simbol titik (.), garis bawah (_), dan strip (-). Tanpa spasi atau huruf besar.</p>
                @error('username')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div class="field">
                <label class="label" for="email">Email <span class="req">*</span></label>
                <input type="email" id="email" name="email"
                       class="input @error('email') is-invalid @enderror"
                       value="{{ old('email') }}" required autocomplete="email" maxlength="100">
                @error('email')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div class="field">
                <label class="label" for="no_tlpn">Nomor WhatsApp <span class="text-muted">(opsional)</span></label>
                <input type="tel" id="no_tlpn" name="no_tlpn"
                       class="input @error('no_tlpn') is-invalid @enderror"
                       value="{{ old('no_tlpn') }}" autocomplete="tel" maxlength="20"
                       placeholder="0812xxxxxxxx">
                @error('no_tlpn')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div class="field">
                <label class="label" for="password">Password <span class="req">*</span></label>
                <div class="input-group">
                    <input type="password" id="password" name="password"
                           class="input @error('password') is-invalid @enderror"
                           required autocomplete="new-password" minlength="8">
                    <button type="button" class="input-affix cursor-pointer" data-toggle-password="password"
                            aria-label="Tampilkan password">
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
                    <button type="button" class="input-affix cursor-pointer" data-toggle-password="password_confirmation"
                            aria-label="Tampilkan konfirmasi password">
                        <i class="fa-solid fa-eye" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            <div class="field">
                <label class="checkbox">
                    <input type="checkbox" name="agree_terms" value="1" required
                           class="@error('agree_terms') is-invalid @enderror"
                           @checked(old('agree_terms'))>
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
