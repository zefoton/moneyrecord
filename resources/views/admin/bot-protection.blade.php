@extends('layouts.admin')

@section('title', 'Bot Protection')
@section('page-title', 'Bot Protection (Cloudflare Turnstile)')

@section('content')
    @if (session('status'))
        <div class="alert alert-success mb-4" role="alert">
            <i class="fa-solid fa-circle-check alert-icon" aria-hidden="true"></i>
            <div>{{ session('status') }}</div>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger mb-4" role="alert" style="background:rgba(239, 68, 68, 0.12);border:1px solid #ef4444;color:#fca5a5;padding:12px;border-radius:8px;">
            <i class="fa-solid fa-circle-exclamation alert-icon" aria-hidden="true"></i>
            <div>{{ session('error') }}</div>
        </div>
    @endif

    <div class="card" style="max-width: 860px; margin: 0 auto;">
        <div class="card-head flex items-center justify-between">
            <h2 class="font-semibold text-lg">
                <i class="fa-solid fa-shield-halved text-brand mr-2" aria-hidden="true"></i>
                Pengaturan Bot Protection (Cloudflare Turnstile)
            </h2>
            <div>
                @if ($config['enabled'])
                    <span class="badge {{ $config['is_production'] ? 'badge-warning' : 'badge-brand' }}">
                        {{ $config['is_production'] ? 'Production' : 'Development' }} (Aktif)
                    </span>
                @else
                    <span class="badge badge-neutral">Nonaktif</span>
                @endif
            </div>
        </div>

        <div class="card-body">
            <form action="{{ route('admin.sistem.bot-protection.update') }}" method="POST" id="form-bot-protection">
                @csrf
                @method('PUT')

                {{-- 2 TOGGLE UTAMA --}}
                <div class="grid-2 gap-4 mb-4 p-4 rounded" style="background:rgba(255,255,255,0.02);border:1px solid rgba(255,255,255,0.08);">
                    {{-- Toggle 1: Nyalakan / Nonaktifkan --}}
                    <div>
                        <div class="font-semibold mb-1" style="font-size:0.95rem;">Status Proteksi Bot</div>
                        <label class="switch my-2">
                            <input type="checkbox" name="enabled" id="toggle-enabled" value="1"
                                   @checked($config['enabled'])>
                            <span class="switch-track" aria-hidden="true"></span>
                            <span id="label-enabled" class="font-semibold" style="color: {{ $config['enabled'] ? '#10b981' : '#94a3b8' }}">
                                {{ $config['enabled'] ? 'Aktif (Menyala)' : 'Nonaktif (Mati)' }}
                            </span>
                        </label>
                        <p class="text-muted" style="font-size:0.8rem;margin:0;">
                            Menyalakan proteksi bot Cloudflare Turnstile pada Login, Registrasi, dan form Kode OTP.
                        </p>
                    </div>

                    {{-- Toggle 2: Development / Production --}}
                    <div>
                        <div class="font-semibold mb-1" style="font-size:0.95rem;">Mode Lingkungan</div>
                        <label class="switch my-2">
                            <input type="checkbox" name="is_production" id="toggle-production" value="1"
                                   @checked($config['is_production'])>
                            <span class="switch-track" aria-hidden="true"></span>
                            <span id="label-mode" class="font-semibold" style="color: {{ $config['is_production'] ? '#f59e0b' : '#3b82f6' }}">
                                {{ $config['is_production'] ? 'Mode Production (Wajib Sukses)' : 'Mode Development (Bisa di-skip)' }}
                            </span>
                        </label>
                        <p class="text-muted" style="font-size:0.8rem;margin:0;">
                            Saat mode Development, captcha dapat dilewati saat testing. Saat Production, bot tanpa token valid wajib diblokir.
                        </p>
                    </div>
                </div>

                {{-- FORM INPUT KEYS --}}
                <div class="mb-4">
                    <div class="field mb-3">
                        <label class="label font-semibold" for="site_key">Site Key (Kunci Publik Turnstile)</label>
                        <input type="text" id="site_key" name="site_key" class="input font-mono"
                               placeholder="0x4AAAAAA..."
                               value="{{ old('site_key', $config['site_key']) }}">
                        <p class="field-hint" style="font-size:0.8rem;">
                            Kunci publik dari dashboard Cloudflare. Jika kosong, sistem otomatis memakai test key dummy resmi Cloudflare.
                        </p>
                    </div>

                    <div class="field mb-3">
                        <label class="label font-semibold" for="secret_key">Secret Key (Kunci Utama)</label>
                        <input type="text" id="secret_key" name="secret_key" class="input font-mono"
                               placeholder="0x4AAAAAA..."
                               value="{{ old('secret_key', $config['secret_key']) }}">
                        <p class="field-hint" style="font-size:0.8rem;">
                            Kunci rahasia aktif yang digunakan server untuk verifikasi ke Cloudflare.
                        </p>
                    </div>

                    <div class="field mb-4">
                        <label class="label font-semibold" for="previous_secret_key">Previous Secret Key (Kunci Rotasi / Cadangan)</label>
                        <input type="text" id="previous_secret_key" name="previous_secret_key" class="input font-mono"
                               placeholder="0x4AAAAAA..."
                               value="{{ old('previous_secret_key', $config['previous_secret_key']) }}">
                        <p class="field-hint" style="font-size:0.8rem;">
                            Kunci rahasia sebelumnya. Berguna agar token in-flight tidak gagal saat Anda merotasi Secret Key.
                        </p>
                    </div>
                </div>

                {{-- ACTION BUTTONS --}}
                <div class="flex items-center justify-between pt-2 border-t" style="border-color: rgba(255,255,255,0.08);">
                    <div class="flex items-center gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-floppy-disk mr-1" aria-hidden="true"></i> Simpan Pengaturan
                        </button>
                        <button type="button" class="btn btn-secondary" id="btn-quick-test">
                            <i class="fa-solid fa-bolt mr-1" aria-hidden="true"></i> Uji Koneksi Turnstile
                        </button>
                    </div>
                    <a href="{{ route('admin.sistem.index') }}" class="btn btn-ghost text-muted">
                        Kembali ke Sistem
                    </a>
                </div>
            </form>

            {{-- LIVE TEST RESULT BOX --}}
            <div id="test-result-box" class="mt-4 p-3 rounded hidden" style="font-size:0.85rem;"></div>

            {{-- MINI WIDGET PREVIEW (UNTUK MENCOBA TANTANGAN REAL) --}}
            <div class="mt-4 p-3 rounded" style="background:rgba(0,0,0,0.2);border:1px dashed rgba(255,255,255,0.1);">
                <div class="text-muted font-semibold mb-2" style="font-size:0.8rem;">
                    <i class="fa-solid fa-fingerprint mr-1"></i> Preview / Uji Tantangan Widget Turnstile:
                </div>
                <div class="flex flex-col items-center justify-center py-2">
                    <div class="cf-turnstile"
                         data-sitekey="{{ $config['effective_site_key'] }}"
                         data-callback="onTurnstileTested"
                         data-theme="auto"></div>
                    <div id="widget-token-note" class="text-muted mt-2 text-xs">
                        Centang widget di atas untuk menguji apakah browser berhasil memuat tantangan Turnstile.
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
    // Callback saat widget dicentang
    window.onTurnstileTested = function(token) {
        const note = document.getElementById('widget-token-note');
        if (note) {
            note.innerHTML = '<span style="color:#10b981;font-weight:600;"><i class="fa-solid fa-check-circle mr-1"></i> Widget Turnstile Berhasil Lolos! Token didapatkan.</span>';
        }
    };

    document.addEventListener('DOMContentLoaded', function () {
        // Dynamic label toggles
        const toggleEnabled = document.getElementById('toggle-enabled');
        const labelEnabled = document.getElementById('label-enabled');
        if (toggleEnabled && labelEnabled) {
            toggleEnabled.addEventListener('change', function () {
                if (this.checked) {
                    labelEnabled.textContent = 'Aktif (Menyala)';
                    labelEnabled.style.color = '#10b981';
                } else {
                    labelEnabled.textContent = 'Nonaktif (Mati)';
                    labelEnabled.style.color = '#94a3b8';
                }
            });
        }

        const toggleProduction = document.getElementById('toggle-production');
        const labelMode = document.getElementById('label-mode');
        if (toggleProduction && labelMode) {
            toggleProduction.addEventListener('change', function () {
                if (this.checked) {
                    labelMode.textContent = 'Mode Production (Wajib Sukses)';
                    labelMode.style.color = '#f59e0b';
                } else {
                    labelMode.textContent = 'Mode Development (Bisa di-skip)';
                    labelMode.style.color = '#3b82f6';
                }
            });
        }

        // Quick Test Button
        const btnTest = document.getElementById('btn-quick-test');
        const resultBox = document.getElementById('test-result-box');

        if (btnTest && resultBox) {
            btnTest.addEventListener('click', async function () {
                const secret = document.getElementById('secret_key')?.value || '';
                const prevSecret = document.getElementById('previous_secret_key')?.value || '';
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

                btnTest.disabled = true;
                btnTest.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i> Menguji...';

                resultBox.classList.remove('hidden');
                resultBox.style.background = 'rgba(59, 130, 246, 0.1)';
                resultBox.style.border = '1px solid #3b82f6';
                resultBox.style.color = '#93c5fd';
                resultBox.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin mr-1"></i> Menghubungi API Cloudflare...';

                try {
                    const response = await fetch('{{ route("admin.sistem.bot-protection.test") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({
                            secret_key: secret,
                            previous_secret_key: prevSecret,
                        }),
                    });

                    const data = await response.json();

                    if (response.ok && data.success) {
                        resultBox.style.background = 'rgba(16, 185, 129, 0.12)';
                        resultBox.style.border = '1px solid #10b981';
                        resultBox.style.color = '#6ee7b7';
                        resultBox.innerHTML = '<i class="fa-solid fa-circle-check mr-1"></i> <strong>' + data.message + '</strong>';
                    } else {
                        resultBox.style.background = 'rgba(239, 68, 68, 0.12)';
                        resultBox.style.border = '1px solid #ef4444';
                        resultBox.style.color = '#fca5a5';
                        resultBox.innerHTML = '<i class="fa-solid fa-circle-xmark mr-1"></i> <strong>' + (data.message || 'Pengujian gagal.') + '</strong>';
                    }
                } catch (e) {
                    resultBox.style.background = 'rgba(239, 68, 68, 0.12)';
                    resultBox.style.border = '1px solid #ef4444';
                    resultBox.style.color = '#fca5a5';
                    resultBox.innerHTML = '<i class="fa-solid fa-triangle-exclamation mr-1"></i> Gagal menghubungi server: ' + e.message;
                } finally {
                    btnTest.disabled = false;
                    btnTest.innerHTML = '<i class="fa-solid fa-bolt mr-1"></i> Uji Koneksi Turnstile';
                }
            });
        }
    });
</script>
@endpush
