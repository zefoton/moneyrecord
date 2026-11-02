@extends('layouts.admin')

@section('title', 'Bot Protection (Cloudflare Turnstile)')
@section('page-title', 'Bot Protection (Cloudflare Turnstile)')

@section('content')
    {{-- Status Strip KPI --}}
    <div class="admin-kpi mb-4">
        <div class="stat {{ $config['enabled'] ? 'stat-income' : 'stat-neutral' }}">
            <div class="stat-label">Status Proteksi</div>
            <p class="stat-value">{{ $config['enabled'] ? 'AKTIF' : 'NONAKTIF' }}</p>
            <p class="stat-meta">
                {{ $config['enabled'] ? 'Form publik dilindungi Turnstile' : 'Semua proteksi bot dimatikan' }}
            </p>
        </div>

        <div class="stat {{ $config['mode'] === 'production' ? 'stat-warning' : 'stat-brand' }}">
            <div class="stat-label">Mode Operasi</div>
            <p class="stat-value">{{ strtoupper($config['mode']) }}</p>
            <p class="stat-meta">
                @if ($config['mode'] === 'production')
                    <span class="text-warning"><i class="fa-solid fa-lock" aria-hidden="true"></i> Wajib Sukses (Strict)</span>
                @else
                    <span class="text-brand"><i class="fa-solid fa-code" aria-hidden="true"></i> Dapat di-skip / testing</span>
                @endif
            </p>
        </div>

        <div class="stat {{ $config['has_secret'] && !empty($config['site_key']) ? 'stat-info' : 'stat-expense' }}">
            <div class="stat-label">Konfigurasi Kunci</div>
            <p class="stat-value">
                {{ $config['has_secret'] && !empty($config['site_key']) ? 'Lengkap' : ($config['has_secret'] || !empty($config['site_key']) ? 'Parsial' : 'Kosong') }}
            </p>
            <p class="stat-meta">
                {{ $config['has_previous_secret'] ? 'Rotasi Kunci (Previous Key) Aktif' : 'Single Secret Key' }}
            </p>
        </div>

        <div class="stat {{ $config['last_test_status'] === 'success' ? 'stat-income' : ($config['last_test_status'] === 'failed' ? 'stat-expense' : 'stat-neutral') }}">
            <div class="stat-label">Uji Terakhir</div>
            <p class="stat-value">
                @if ($config['last_test_status'] === 'success')
                    BERHASIL
                @elseif ($config['last_test_status'] === 'failed')
                    GAGAL
                @else
                    Belum Diuji
                @endif
            </p>
            <p class="stat-meta">
                @if ($config['last_tested_at'])
                    {{ \Illuminate\Support\Carbon::parse($config['last_tested_at'])->translatedFormat('d M Y, H:i') }}
                @else
                    Lakukan pengujian di panel bawah
                @endif
            </p>
        </div>
    </div>

    @if (session('status'))
        <div class="alert alert-success mb-4" role="alert">
            <i class="fa-solid fa-circle-check alert-icon" aria-hidden="true"></i>
            <div>{{ session('status') }}</div>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger mb-4" role="alert" style="background:rgba(239, 68, 68, 0.12);border:1px solid #ef4444;color:#fca5a5;padding:12px;border-radius:8px;word-break:break-word;">
            <i class="fa-solid fa-circle-exclamation alert-icon" aria-hidden="true"></i>
            <div>{{ session('error') }}</div>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger mb-4" role="alert" style="background:rgba(239, 68, 68, 0.12);border:1px solid #ef4444;color:#fca5a5;padding:12px;border-radius:8px;word-break:break-word;">
            <div style="font-weight:600;margin-bottom:4px;">Gagal memproses konfigurasi:</div>
            <ul style="margin:0;padding-left:20px;font-size:12px;">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid-2 items-start mb-4">
        {{-- ==================== KOLOM KIRI: FORM PENGATURAN ==================== --}}
        <div class="card">
            <div class="card-head">
                <h2 class="font-semibold">
                    <i class="fa-solid fa-shield-halved text-brand mr-2" aria-hidden="true"></i>
                    Konfigurasi Cloudflare Turnstile
                </h2>
            </div>
            <div class="card-body">
                <form action="{{ route('admin.sistem.bot-protection.update') }}" method="POST" id="turnstile-config-form">
                    @csrf
                    @method('PUT')

                    {{-- Switch Master Aktifkan Proteksi --}}
                    <div class="mb-4 p-3 rounded" style="background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.08);">
                        <label class="switch">
                            <input type="checkbox" name="enabled" id="turnstile-enabled" value="1"
                                   @checked($config['enabled'])>
                            <span class="switch-track" aria-hidden="true"></span>
                            <span class="font-semibold" style="font-size: 0.95rem;">Aktifkan Bot Protection</span>
                        </label>
                        <p class="field-hint mt-1 text-muted" style="font-size:0.8rem;margin-left:44px;">
                            Bila aktif, tantangan Cloudflare Turnstile akan dicek pada halaman publik sensitif (Login, Registrasi, dan Lupa Password).
                        </p>
                    </div>

                    {{-- Selector Mode: Develop vs Production --}}
                    <div class="field mb-4">
                        <label class="label font-semibold">Mode Operasional <span class="req">*</span></label>
                        <div class="grid-2 gap-3 mt-1">
                            <label class="p-3 rounded cursor-pointer border transition" id="mode-dev-box"
                                   style="background: {{ $config['mode'] === 'develop' ? 'rgba(59, 130, 246, 0.12)' : 'rgba(255,255,255,0.02)' }};
                                          border-color: {{ $config['mode'] === 'develop' ? '#3b82f6' : 'rgba(255,255,255,0.1)' }};">
                                <div class="flex items-center gap-2 mb-1">
                                    <input type="radio" name="mode" value="develop" id="mode-develop"
                                           @checked($config['mode'] === 'develop') class="mr-1">
                                    <strong style="color: #60a5fa;"><i class="fa-solid fa-flask mr-1"></i> Develop (Pengembangan)</strong>
                                </div>
                                <p class="text-muted" style="font-size: 0.78rem; margin:0; line-height: 1.4;">
                                    Verifikasi fleksibel dan <strong>dapat di-skip</strong>. Jika kunci kosong, otomatis menggunakan kunci uji dummy Cloudflare. Tidak memblokir pengujian lokal.
                                </p>
                            </label>

                            <label class="p-3 rounded cursor-pointer border transition" id="mode-prod-box"
                                   style="background: {{ $config['mode'] === 'production' ? 'rgba(245, 158, 11, 0.12)' : 'rgba(255,255,255,0.02)' }};
                                          border-color: {{ $config['mode'] === 'production' ? '#f59e0b' : 'rgba(255,255,255,0.1)' }};">
                                <div class="flex items-center gap-2 mb-1">
                                    <input type="radio" name="mode" value="production" id="mode-production"
                                           @checked($config['mode'] === 'production') class="mr-1">
                                    <strong style="color: #fbbf24;"><i class="fa-solid fa-shield-check mr-1"></i> Production (Produksi)</strong>
                                </div>
                                <p class="text-muted" style="font-size: 0.78rem; margin:0; line-height: 1.4;">
                                    <strong>Wajib Sukses</strong>. Setiap request dicek ketat ke API Cloudflare. Bot atau request tanpa token valid akan langsung diblokir.
                                </p>
                            </label>
                        </div>
                    </div>

                    {{-- Site Key (Public) --}}
                    <div class="field mb-3">
                        <label class="label font-semibold" for="site_key">
                            Site Key (Client Key)
                        </label>
                        <div class="relative">
                            <input type="text" id="site_key" name="site_key" class="input font-mono"
                                   placeholder="0x4AAAAAA..."
                                   value="{{ old('site_key', $config['site_key']) }}">
                        </div>
                        <p class="field-hint" style="font-size:0.8rem;">
                            Kunci publik Turnstile dari dashboard Cloudflare. Di mode Develop, jika kosong otomatis memakai test key (selalu lolos).
                        </p>
                    </div>

                    {{-- Secret Key --}}
                    <div class="field mb-3">
                        <div class="flex items-center justify-between">
                            <label class="label font-semibold" for="secret_key">
                                Secret Key (Server Key)
                            </label>
                            @if ($config['has_secret'])
                                <span class="badge badge-brand" style="font-size:0.75rem;" title="{{ $config['secret_preview'] }}">
                                    <i class="fa-solid fa-check mr-1"></i> Tersimpan ({{ $config['secret_preview'] }})
                                </span>
                            @else
                                <span class="badge badge-neutral" style="font-size:0.75rem;">Belum diset</span>
                            @endif
                        </div>
                        <div class="relative">
                            <input type="password" id="secret_key" name="secret_key" class="input font-mono"
                                   placeholder="{{ $config['has_secret'] ? 'Masukkan kunci baru jika ingin mengubah' : '0x4AAAAAA...' }}"
                                   autocomplete="new-password">
                        </div>
                        <p class="field-hint" style="font-size:0.8rem;">
                            Kunci rahasia untuk memverifikasi token ke API Cloudflare. Kosongkan jika tidak ingin mengubah kunci tersimpan.
                        </p>
                    </div>

                    {{-- Previous Secret Key (Key Rotation) --}}
                    <div class="field mb-4 p-3 rounded" style="background:rgba(255,255,255,0.02);border:1px solid rgba(255,255,255,0.06);">
                        <div class="flex items-center justify-between mb-1">
                            <label class="label font-semibold text-muted" for="previous_secret_key" style="margin:0;">
                                <i class="fa-solid fa-rotate mr-1"></i> Previous Secret Key (Opsional - Rotasi Kunci)
                            </label>
                            @if ($config['has_previous_secret'])
                                <span class="badge badge-info" style="font-size:0.75rem;">
                                    Tersimpan ({{ $config['previous_secret_preview'] }})
                                </span>
                            @endif
                        </div>
                        <p class="field-hint mb-2" style="font-size:0.78rem;">
                            Gunakan saat melakukan rotasi kunci Turnstile agar token yang sedang berjalan dengan Secret Key lama tetap lolos tanpa downtime.
                        </p>
                        <input type="password" id="previous_secret_key" name="previous_secret_key" class="input font-mono"
                               placeholder="{{ $config['has_previous_secret'] ? 'Masukkan previous secret baru' : '0x4AAAAAA...' }}"
                               autocomplete="new-password">

                        @if ($config['has_previous_secret'])
                            <label class="switch mt-2" style="font-size:0.8rem;">
                                <input type="checkbox" name="clear_previous_secret" value="1">
                                <span class="switch-track" aria-hidden="true"></span>
                                <span class="text-warning">Kosongkan / hapus Previous Secret Key yang tersimpan</span>
                            </label>
                        @endif
                    </div>

                    <div class="flex items-center justify-between pt-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-floppy-disk mr-1" aria-hidden="true"></i> Simpan Konfigurasi
                        </button>
                        <a href="{{ route('admin.sistem.index') }}" class="btn btn-secondary">
                            Kembali ke Sistem
                        </a>
                    </div>
                </form>
            </div>
        </div>

        {{-- ==================== KOLOM KANAN: TESTING & DIAGNOSTIK ==================== --}}
        <div>
            {{-- Kartu Sandbox Uji Coba --}}
            <div class="card mb-4">
                <div class="card-head">
                    <h2 class="font-semibold">
                        <i class="fa-solid fa-vial-circle-check text-accent mr-2" aria-hidden="true"></i>
                        Pusat Uji Coba &amp; Diagnostik Turnstile
                    </h2>
                </div>
                <div class="card-body">
                    <p class="field-hint mb-3" style="font-size:0.85rem;">
                        Uji validitas koneksi dan verifikasi token secara real-time ke Cloudflare Turnstile sebelum memberlakukan mode produksi.
                    </p>

                    {{-- Bagian 1: Uji Handshake API Cepat --}}
                    <div class="p-3 rounded mb-4" style="background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.08);">
                        <div class="font-semibold mb-2" style="font-size: 0.9rem;">
                            <i class="fa-solid fa-bolt text-brand mr-1"></i> Uji Koneksi API &amp; Secret Key
                        </div>
                        <p class="text-muted mb-3" style="font-size: 0.8rem;">
                            Menguji apakah Cloudflare menerima Secret Key yang Anda masukkan tanpa perlu menyelesaikan captcha manual.
                        </p>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" class="btn btn-secondary btn-sm" id="btn-test-secret">
                                <i class="fa-solid fa-key mr-1"></i> Uji Secret Key Utama
                            </button>
                            <button type="button" class="btn btn-secondary btn-sm" id="btn-test-prev-secret">
                                <i class="fa-solid fa-rotate mr-1"></i> Uji Previous Secret Key
                            </button>
                        </div>
                    </div>

                    {{-- Bagian 2: Uji Tantangan Interaktif (Live Widget) --}}
                    <div class="p-3 rounded mb-4" style="background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.08);">
                        <div class="font-semibold mb-2" style="font-size: 0.9rem;">
                            <i class="fa-solid fa-fingerprint text-income mr-1"></i> Uji Tantangan Interaktif (Live Challenge)
                        </div>
                        <p class="text-muted mb-2" style="font-size: 0.8rem;">
                            Selesaikan widget Turnstile berikut untuk menguji verifikasi token secara utuh (end-to-end):
                        </p>

                        {{-- Widget Container --}}
                        <div class="my-3 p-3 rounded flex items-center justify-center" style="background:rgba(0,0,0,0.25);border:1px dashed rgba(255,255,255,0.15);min-height:90px;">
                            <div id="test-turnstile-widget" class="cf-turnstile"
                                 data-sitekey="{{ $config['effective_site_key'] }}"
                                 data-callback="onTurnstileSuccess"
                                 data-error-callback="onTurnstileError"
                                 data-expired-callback="onTurnstileExpired"
                                 data-theme="dark"></div>
                        </div>

                        {{-- Status Token --}}
                        <div class="mb-3">
                            <div class="flex items-center justify-between text-muted" style="font-size:0.75rem;margin-bottom:4px;">
                                <span>Token Hasil Tantangan (cf-turnstile-response):</span>
                                <span id="token-status-badge" class="badge badge-neutral">Menunggu interaksi...</span>
                            </div>
                            <input type="text" id="live-token-input" class="input font-mono text-muted"
                                   placeholder="Token akan terisi otomatis setelah widget dicentang" readonly
                                   style="font-size:0.75rem;padding:6px 10px;">
                        </div>

                        <button type="button" class="btn btn-primary btn-sm btn-block" id="btn-verify-live-token" disabled>
                            <i class="fa-solid fa-paper-plane mr-1"></i> Verifikasi Token ke Cloudflare
                        </button>
                    </div>

                    {{-- Console Log Diagnostik --}}
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <div class="font-semibold text-muted" style="font-size:0.8rem;">
                                <i class="fa-solid fa-terminal mr-1"></i> Output Diagnostik Uji Coba:
                            </div>
                            <button type="button" class="text-muted hover:text-brand" id="btn-clear-log" style="font-size:0.75rem;background:none;border:none;cursor:pointer;">
                                Bersihkan
                            </button>
                        </div>
                        <div id="diagnostic-console" class="p-3 rounded font-mono"
                             style="background:#0b0f19;border:1px solid #1f293d;color:#94a3b8;font-size:0.78rem;min-height:120px;max-height:260px;overflow-y:auto;white-space:pre-wrap;word-break:break-word;">
[Sistem Siap] Pilih salah satu tombol pengujian di atas atau selesaikan widget tantangan Turnstile untuk memulai pengujian.
                        </div>
                    </div>
                </div>
            </div>

            {{-- Kartu Referensi Dummy Keys Cloudflare --}}
            <div class="card">
                <div class="card-head">
                    <h3 class="font-semibold text-muted" style="font-size:0.85rem;">
                        <i class="fa-solid fa-circle-info text-info mr-1"></i> Referensi Kunci Uji Resmi Cloudflare Turnstile
                    </h3>
                </div>
                <div class="card-body" style="font-size:0.8rem;">
                    <p class="text-muted mb-2">
                        Cloudflare menyediakan Site Key dan Secret Key khusus untuk simulasi tanpa biaya dan tanpa kuota:
                    </p>
                    <div class="space-y-2">
                        <div class="p-2 rounded flex items-center justify-between" style="background:rgba(255,255,255,0.03);">
                            <div>
                                <span class="badge badge-brand mr-1">Selalu Lolos</span>
                                <span class="font-mono text-muted">1x00000000000000000000AA</span>
                            </div>
                            <button type="button" class="btn btn-sm btn-secondary copy-dummy-btn"
                                    data-site="1x00000000000000000000AA"
                                    data-secret="1x0000000000000000000000000000000AA">
                                Pakai
                            </button>
                        </div>
                        <div class="p-2 rounded flex items-center justify-between" style="background:rgba(255,255,255,0.03);">
                            <div>
                                <span class="badge badge-expense mr-1">Selalu Blokir</span>
                                <span class="font-mono text-muted">2x00000000000000000000AB</span>
                            </div>
                            <button type="button" class="btn btn-sm btn-secondary copy-dummy-btn"
                                    data-site="2x00000000000000000000AB"
                                    data-secret="2x0000000000000000000000000000000AA">
                                Pakai
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
    // Callback Turnstile Widget
    let currentTurnstileToken = '';

    window.onTurnstileSuccess = function(token) {
        currentTurnstileToken = token;
        const input = document.getElementById('live-token-input');
        const badge = document.getElementById('token-status-badge');
        const verifyBtn = document.getElementById('btn-verify-live-token');

        if (input) input.value = token;
        if (badge) {
            badge.className = 'badge badge-brand';
            badge.innerText = 'Token Diterima (' + token.substring(0, 10) + '...)';
        }
        if (verifyBtn) verifyBtn.disabled = false;

        logConsole('✓ Tantangan Turnstile diselesaikan oleh pengguna! Token berhasil didapatkan.', 'success');
    };

    window.onTurnstileError = function(code) {
        currentTurnstileToken = '';
        const badge = document.getElementById('token-status-badge');
        const verifyBtn = document.getElementById('btn-verify-live-token');

        if (badge) {
            badge.className = 'badge badge-expense';
            badge.innerText = 'Error: ' + code;
        }
        if (verifyBtn) verifyBtn.disabled = true;

        logConsole('✕ Widget Turnstile mengalami error (' + code + '). Pastikan Site Key valid untuk domain ini.', 'error');
    };

    window.onTurnstileExpired = function() {
        currentTurnstileToken = '';
        const input = document.getElementById('live-token-input');
        const badge = document.getElementById('token-status-badge');
        const verifyBtn = document.getElementById('btn-verify-live-token');

        if (input) input.value = '';
        if (badge) {
            badge.className = 'badge badge-warning';
            badge.innerText = 'Kedaluwarsa';
        }
        if (verifyBtn) verifyBtn.disabled = true;

        logConsole('! Token Turnstile kedaluwarsa. Silakan centang kembali widget.', 'warning');
    };

    function logConsole(message, type = 'info') {
        const consoleEl = document.getElementById('diagnostic-console');
        if (!consoleEl) return;

        const time = new Date().toLocaleTimeString();
        let prefix = `[${time}] `;
        let color = '#94a3b8';

        if (type === 'success') color = '#34d399';
        else if (type === 'error') color = '#f87171';
        else if (type === 'warning') color = '#fbbf24';

        const line = document.createElement('div');
        line.style.color = color;
        line.style.marginBottom = '4px';
        line.innerText = prefix + message;

        consoleEl.appendChild(line);
        consoleEl.scrollTop = consoleEl.scrollHeight;
    }

    document.addEventListener('DOMContentLoaded', function () {
        // Mode Switch visual highlight
        const modeDev = document.getElementById('mode-develop');
        const modeProd = document.getElementById('mode-production');
        const boxDev = document.getElementById('mode-dev-box');
        const boxProd = document.getElementById('mode-prod-box');

        function updateModeHighlights() {
            if (modeDev && modeDev.checked) {
                if (boxDev) {
                    boxDev.style.background = 'rgba(59, 130, 246, 0.12)';
                    boxDev.style.borderColor = '#3b82f6';
                }
                if (boxProd) {
                    boxProd.style.background = 'rgba(255,255,255,0.02)';
                    boxProd.style.borderColor = 'rgba(255,255,255,0.1)';
                }
            } else if (modeProd && modeProd.checked) {
                if (boxDev) {
                    boxDev.style.background = 'rgba(255,255,255,0.02)';
                    boxDev.style.borderColor = 'rgba(255,255,255,0.1)';
                }
                if (boxProd) {
                    boxProd.style.background = 'rgba(245, 158, 11, 0.12)';
                    boxProd.style.borderColor = '#f59e0b';
                }
            }
        }

        if (modeDev) modeDev.addEventListener('change', updateModeHighlights);
        if (modeProd) modeProd.addEventListener('change', updateModeHighlights);

        // Dummy keys applicator
        document.querySelectorAll('.copy-dummy-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                const site = this.getAttribute('data-site');
                const secret = this.getAttribute('data-secret');
                const siteInput = document.getElementById('site_key');
                const secretInput = document.getElementById('secret_key');

                if (siteInput) siteInput.value = site;
                if (secretInput) secretInput.value = secret;

                logConsole(`Kunci uji resmi Cloudflare dimasukkan ke formulir: SiteKey=${site}`, 'info');
            });
        });

        // Clear log
        const clearBtn = document.getElementById('btn-clear-log');
        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                const c = document.getElementById('diagnostic-console');
                if (c) c.innerHTML = '[Log dibersihkan] Siap untuk pengujian berikutnya.\n';
            });
        }

        // Generic AJAX test sender
        async function runDiagnostic(params) {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
                || '{{ csrf_token() }}';

            logConsole('Mengirim permintaan uji ke server & Cloudflare API...', 'info');

            try {
                const response = await fetch('{{ route("admin.sistem.bot-protection.test") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify(params),
                });

                const data = await response.json();

                if (response.ok && data.success) {
                    logConsole('✓ ' + data.message, 'success');
                    if (data.hostname) logConsole(`  Hostname: ${data.hostname} | Timestamp: ${data.challenge_ts}`, 'success');
                    if (data.note) logConsole(`  Catatan: ${data.note}`, 'info');
                    if (data.raw) logConsole('  Raw: ' + JSON.stringify(data.raw), 'info');
                } else {
                    logConsole('✕ ' + (data.message || 'Pengujian gagal'), 'error');
                    if (data.friendly) logConsole('  Info: ' + data.friendly, 'warning');
                    if (data.codes && data.codes.length > 0) logConsole('  Error Codes: ' + data.codes.join(', '), 'error');
                }
            } catch (err) {
                logConsole('✕ Error saat memanggil endpoint uji: ' + err.message, 'error');
            }
        }

        // Uji Secret Key Utama (API Handshake)
        const btnTestSecret = document.getElementById('btn-test-secret');
        if (btnTestSecret) {
            btnTestSecret.addEventListener('click', function () {
                const secret = document.getElementById('secret_key')?.value || '';
                logConsole('Memulai handshake API Cloudflare untuk Secret Key Utama...', 'info');
                runDiagnostic({
                    test_target: 'primary',
                    secret_key: secret,
                });
            });
        }

        // Uji Previous Secret Key (API Handshake)
        const btnTestPrevSecret = document.getElementById('btn-test-prev-secret');
        if (btnTestPrevSecret) {
            btnTestPrevSecret.addEventListener('click', function () {
                const prevSecret = document.getElementById('previous_secret_key')?.value || '';
                logConsole('Memulai handshake API Cloudflare untuk Previous Secret Key...', 'info');
                runDiagnostic({
                    test_target: 'previous',
                    previous_secret_key: prevSecret,
                });
            });
        }

        // Uji Live Challenge Token
        const btnVerifyLive = document.getElementById('btn-verify-live-token');
        if (btnVerifyLive) {
            btnVerifyLive.addEventListener('click', function () {
                if (!currentTurnstileToken) {
                    logConsole('Harap selesaikan tantangan widget Turnstile terlebih dahulu.', 'warning');
                    return;
                }

                const secret = document.getElementById('secret_key')?.value || '';
                const prevSecret = document.getElementById('previous_secret_key')?.value || '';
                const mode = document.querySelector('input[name="mode"]:checked')?.value || 'develop';

                logConsole('Mengirim Live Token Turnstile untuk diverifikasi...', 'info');
                runDiagnostic({
                    token: currentTurnstileToken,
                    secret_key: secret,
                    previous_secret_key: prevSecret,
                    mode: mode,
                    test_target: 'primary',
                });
            });
        }
    });
</script>
@endpush

