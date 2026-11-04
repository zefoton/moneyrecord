@extends('layouts.admin')

@section('title', 'Aplikasi Mobile')
@section('page-title', 'Pengaturan Aplikasi Mobile Android')

@section('content')
    {{-- Status Strip KPI --}}
    <div class="admin-kpi mb-4">
        <div class="stat stat-brand">
            <div class="stat-label">Versi Rilis APK</div>
            <p class="stat-value">v{{ $config['apk_version'] }}</p>
            <p class="stat-meta">{{ $config['apk_filename'] }}</p>
        </div>

        <div class="stat stat-info">
            <div class="stat-label">Ukuran Berkas Rilis</div>
            <p class="stat-value">{{ $config['apk_size'] }}</p>
            <p class="stat-meta">{{ $config['apk_uploaded_at'] ? \Illuminate\Support\Carbon::parse($config['apk_uploaded_at'])->translatedFormat('d M Y, H:i') : 'Bawaan Sistem' }}</p>
        </div>

        <div class="stat {{ $config['enable_playstore'] ? 'stat-income' : 'stat-neutral' }}">
            <div class="stat-label">Google Play Store</div>
            <p class="stat-value">{{ $config['enable_playstore'] ? 'AKTIF' : 'Nonaktif' }}</p>
            <p class="stat-meta">{{ $config['enable_playstore'] ? 'Tautan tampil di portal' : 'Download APK langsung' }}</p>
        </div>

        <div class="stat {{ $config['force_update'] ? 'stat-warning' : 'stat-neutral' }}">
            <div class="stat-label">Pembaruan Wajib</div>
            <p class="stat-value">{{ $config['force_update'] ? 'AKTIF' : 'Nonaktif' }}</p>
            <p class="stat-meta">Versi Min: v{{ $config['min_version'] }}</p>
        </div>
    </div>

    <div class="flex items-center justify-between mb-4 flex-wrap gap-2">
        <a href="{{ route('mobile.changelog') }}" target="_blank" class="btn btn-ghost btn-sm">
            <i class="fa-solid fa-arrow-up-right-from-square mr-1"></i> Buka Halaman Publik /mobile/changelog
        </a>
        <a href="{{ route('admin.mobile-changelog.index') }}" class="btn btn-secondary btn-sm">
            <i class="fa-solid fa-clock-rotate-left mr-1"></i> Kelola Catatan Rilis Mobile (Changelog)
        </a>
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
            <div style="font-weight:600;margin-bottom:4px;">Gagal memproses permintaan:</div>
            <ul style="margin:0;padding-left:20px;font-size:12px;">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid-2 items-start mb-4">
        {{-- Kartu Kiri: Form Pengaturan Utama --}}
        <form action="{{ route('admin.mobile.update') }}" method="POST" class="card">
            @csrf
            @method('PUT')
            <div class="card-head">
                <h2 class="font-semibold"><i class="fa-solid fa-sliders text-accent mr-2" aria-hidden="true"></i> Konfigurasi Aplikasi &amp; Kebijakan Update</h2>
            </div>
            <div class="card-body">
                <div class="field">
                    <label class="label" for="api_version">Versi API Mobile <span class="req">*</span></label>
                    <input type="text" id="api_version" name="api_version" class="input" required
                           value="{{ old('api_version', $config['api_version'] ?? 'v1') }}"
                           placeholder="v1">
                    <p class="field-hint">Versi API aktif (misal <code>v1</code> atau <code>v2</code>). Endpoint discovery <code>/api/mobile</code> otomatis menyelaraskan rute mobile.</p>
                    @error('api_version')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label class="label" for="api_path">Path Prefix API <span class="req">*</span></label>
                    <input type="text" id="api_path" name="api_path" class="input" required
                           value="{{ old('api_path', $config['api_path']) }}"
                           placeholder="/api/mobile/v1">
                    <p class="field-hint">Path rute endpoint API yang disediakan server (misal <code>/api/mobile/v1</code>).</p>
                    @error('api_path')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid-2 gap-3">
                    <div class="field">
                        <label class="label" for="min_version">Versi Minimum Aplikasi <span class="req">*</span></label>
                        <input type="text" id="min_version" name="min_version" class="input" required
                               value="{{ old('min_version', $config['min_version']) }}"
                               placeholder="1.3.0">
                        <p class="field-hint">Batas minimum (SemVer) sebelum wajib update.</p>
                        @error('min_version')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="field">
                        <label class="label" for="apk_version">Versi Rilis Publik <span class="req">*</span></label>
                        <input type="text" id="apk_version" name="apk_version" class="input" required
                               value="{{ old('apk_version', $config['apk_version']) }}"
                               placeholder="1.3.0">
                        <p class="field-hint">Versi aktif yang ditawarkan untuk diunduh.</p>
                        @error('apk_version')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="field">
                    <label class="label" for="apk_size">Ukuran Berkas APK (Dinamis) <span class="req">*</span></label>
                    <input type="text" id="apk_size" name="apk_size" class="input" required
                           value="{{ old('apk_size', $config['apk_size']) }}"
                           placeholder="2.68 MB">
                    <p class="field-hint">Label ukuran berkas APK yang tampil ke publik (dapat disesuaikan secara bebas/dinamis).</p>
                    @error('apk_size')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field mb-0">
                    <label class="check-line" for="force_update">
                        <input type="checkbox" id="force_update" name="force_update" value="1"
                               @checked(old('force_update', $config['force_update']))>
                        <span>Aktifkan Pembaruan Wajib (Force Update)</span>
                    </label>
                    <p class="field-hint">Pengguna dengan versi di bawah versi minimum tidak dapat melanjutkan sebelum memperbarui aplikasi.</p>
                </div>

                <div class="field mt-3">
                    <label class="label" for="update_message">Pesan Peringatan Update</label>
                    <textarea id="update_message" name="update_message" class="input textarea" rows="2" required
                              placeholder="Tersedia pembaruan penting. Silakan perbarui aplikasi Anda.">{{ old('update_message', $config['update_message']) }}</textarea>
                    @error('update_message')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field mt-3">
                    <label class="check-line" for="toggle-playstore">
                        <input type="checkbox" id="toggle-playstore" name="enable_playstore" value="1"
                               @checked(old('enable_playstore', $config['enable_playstore']))>
                        <span>Tampilkan Google Play Store</span>
                    </label>

                    <div id="playstore-url-box" class="mt-2 {{ old('enable_playstore', $config['enable_playstore']) ? '' : 'hidden' }}">
                        <input type="url" id="playstore-url-input" name="playstore_url" class="input"
                               value="{{ old('playstore_url', $config['playstore_url']) }}"
                               placeholder="https://play.google.com/store/apps/details?id=com.beznproject.moneyrecord.mobile">
                        <p class="field-hint">Tautan resmi Google Play Store.</p>
                    </div>
                </div>

                <div class="pt-3 border-t mt-4 flex justify-end">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-floppy-disk mr-1" aria-hidden="true"></i> Simpan Pengaturan Aplikasi
                    </button>
                </div>
            </div>
        </form>

        {{-- Kartu Kanan: Unggah Berkas APK Baru (Terpisah) --}}
        <div>
            <div class="card mb-4">
                <div class="card-head">
                    <h2 class="font-semibold"><i class="fa-solid fa-cloud-arrow-up text-accent mr-2" aria-hidden="true"></i> Unggah Berkas APK Baru</h2>
                </div>
                <div class="card-body">
                    {{-- Status APK Aktif Saat Ini --}}
                    <div class="p-3 mb-4 rounded flex items-center justify-between" style="background: var(--surface-elev, #161922); border: 1px solid var(--border);">
                        <div>
                            <div class="text-xs text-muted">APK Rilis Aktif Saat Ini:</div>
                            <div class="font-semibold text-sm mt-0.5 text-accent flex items-center gap-1.5">
                                <i class="fa-solid fa-cube"></i> {{ $config['apk_filename'] }}
                            </div>
                            <div class="text-xs text-muted mt-1">
                                Versi: <span class="badge badge-subtle">v{{ $config['apk_version'] }}</span> &middot;
                                Ukuran: <strong>{{ $config['apk_size'] }}</strong>
                            </div>
                        </div>
                        <a href="{{ route('download.apk') }}" class="btn btn-secondary btn-sm" target="_blank">
                            <i class="fa-solid fa-download mr-1"></i> Unduh APK Aktif
                        </a>
                    </div>

                    <form id="form-upload-apk" action="{{ route('admin.mobile.upload-apk') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="field">
                            <label class="label" for="apk_file">Pilih Berkas APK (.apk) <span class="req">*</span></label>
                            <input type="file" id="apk_file" name="apk_file" accept=".apk" class="input" required>
                            <p class="field-hint">Pilih berkas instalasi biner <code>.apk</code> rilis Android (maksimal 250MB).</p>
                            @error('apk_file')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid-2 gap-3">
                            <div class="field">
                                <label class="label" for="release_version">Versi Rilis (Opsional)</label>
                                <input type="text" id="release_version" name="release_version" class="input"
                                       placeholder="Contoh: 1.3.0">
                                <p class="field-hint">Jika kosong, diambil dari nama berkas.</p>
                            </div>
                            <div class="field">
                                <label class="label" for="release_size">Label Ukuran (Opsional)</label>
                                <input type="text" id="release_size" name="release_size" class="input"
                                       placeholder="Contoh: 2.68 MB">
                                <p class="field-hint">Jika kosong, dihitung otomatis.</p>
                            </div>
                        </div>

                        {{-- Indikator & Progress Bar Unggah APK --}}
                        <div id="apk-upload-progress-container" class="mt-3 hidden" hidden style="display: none !important; border-radius: 10px; border: 1px solid #10b981; background: rgba(16, 185, 129, 0.06); padding: 14px;">
                            <div class="flex items-center justify-between mb-2">
                                <div class="flex items-center gap-2">
                                    <span id="apk-progress-spinner" class="inline-block"></span>
                                    <span id="apk-progress-status" style="font-weight: 600; font-size: 13px; color: #065f46;">
                                        Mengunggah berkas APK...
                                    </span>
                                </div>
                                <span id="apk-progress-percent" style="font-weight: 700; font-size: 14px; color: #10b981;">
                                    0%
                                </span>
                            </div>

                            <div style="width: 100%; height: 10px; background: rgba(0, 0, 0, 0.08); border-radius: 999px; overflow: hidden; position: relative;">
                                <div id="apk-progress-bar" style="width: 0%; height: 100%; background: linear-gradient(90deg, #10b981, #059669); border-radius: 999px; transition: width 0.15s ease-out;"></div>
                            </div>

                            <div class="flex items-center justify-between text-xs text-muted mt-2" style="margin-top: 6px; font-size: 11px; color: #6b7280;">
                                <span id="apk-progress-bytes">0 MB / 0 MB</span>
                                <span id="apk-progress-speed">Kecepatan: 0 KB/s</span>
                            </div>
                        </div>

                        {{-- Alert Error Unggah APK --}}
                        <div id="apk-upload-error-alert" class="mt-3 hidden" hidden style="display: none !important; border: 1px solid #f87171; background: #fef2f2; color: #dc2626; border-radius: 8px; padding: 10px 14px; font-size: 13px;">
                            <i class="fa-solid fa-circle-exclamation mr-1"></i> <span id="apk-upload-error-text"></span>
                        </div>

                        <div class="pt-2 flex justify-end">
                            <button type="submit" id="btn-submit-apk" class="btn btn-brand" style="background:#10b981;color:#fff;font-weight:600;">
                                <i class="fa-solid fa-upload mr-1"></i> Unggah Berkas APK
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Kartu Riwayat Versi Aplikasi yang Pernah Diunggah --}}
    <div class="card mb-4">
        <div class="card-head flex items-center justify-between flex-wrap gap-2">
            <div class="flex items-center gap-2">
                <i class="fa-solid fa-list-check text-accent" aria-hidden="true"></i>
                <h2 class="font-semibold">Daftar Versi Rilis APK Tersimpan</h2>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                <form action="{{ route('admin.mobile.scan-local-apk') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="btn btn-secondary btn-sm" title="Pindai file APK yang ada di folder public/downloads di server">
                        <i class="fa-solid fa-arrows-rotate mr-1"></i> Pindai APK Server
                    </button>
                </form>
                <span class="badge badge-subtle text-xs">Total: {{ $releases->count() }} Berkas</span>
            </div>
        </div>
        <div class="card-body">
            <p class="sys-subhead text-muted mb-3">
                Seluruh berkas APK yang pernah diunggah ke server. Anda dapat mengaktifkan kembali versi sebelumnya, mengunduh file biner, atau menghapus arsip yang tidak digunakan.
            </p>

            @if ($releases->isNotEmpty())
                <div class="table-wrap">
                    <table class="table responsive-card-table">
                        <thead>
                            <tr>
                                <th>Nama Berkas</th>
                                <th>Versi</th>
                                <th>Ukuran Berkas</th>
                                <th>Waktu Unggah</th>
                                <th>Status Rilis</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($releases as $rel)
                                <tr>
                                    <td data-label="Nama Berkas">
                                        <div class="font-semibold text-sm text-right md:text-left">{{ $rel->filename }}</div>
                                        <div class="text-xs text-muted text-right md:text-left">{{ $rel->original_name }}</div>
                                    </td>
                                    <td data-label="Versi">
                                        <span class="badge badge-subtle font-mono">v{{ $rel->version }}</span>
                                    </td>
                                    <td data-label="Ukuran">
                                        <span class="text-xs font-semibold">{{ $rel->size }}</span>
                                    </td>
                                    <td data-label="Waktu">
                                        <div class="text-xs">{{ $rel->created_at->translatedFormat('d M Y, H:i') }}</div>
                                        <div class="text-xs text-muted">{{ $rel->created_at->diffForHumans() }}</div>
                                    </td>
                                    <td data-label="Status">
                                        @if ($rel->is_active)
                                            <span class="badge badge-success">
                                                <i class="fa-solid fa-circle-check mr-1"></i> Aktif Digunakan
                                            </span>
                                        @else
                                            <span class="badge badge-muted">Arsip</span>
                                        @endif
                                    </td>
                                    <td data-label="Aksi" class="text-right">
                                        <div class="flex items-center justify-end gap-2">
                                            @if (! $rel->is_active)
                                                <form action="{{ route('admin.mobile.apk.activate', $rel) }}" method="POST" class="inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-secondary btn-sm" title="Gunakan versi ini sebagai rilis publik">
                                                        <i class="fa-solid fa-check mr-1"></i> Gunakan Versi Ini
                                                    </button>
                                                </form>
                                            @endif

                                            <a href="{{ route('admin.mobile.apk.download', $rel) }}" class="btn btn-secondary btn-sm" title="Unduh Berkas APK">
                                                <i class="fa-solid fa-download"></i>
                                            </a>

                                            @if (! $rel->is_active)
                                                <form action="{{ route('admin.mobile.apk.destroy', $rel) }}" method="POST" class="inline"
                                                      data-confirm="Apakah Anda yakin ingin menghapus berkas APK ini dari arsip?" data-confirm-title="Hapus Berkas APK" data-confirm-text="Ya, Hapus" data-confirm-danger="true">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-danger btn-sm" title="Hapus berkas ini">
                                                        <i class="fa-solid fa-trash"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-muted sys-subhead">Belum ada berkas APK yang diunggah.</p>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
    document.addEventListener('DOMContentLoaded', function () {
        const toggle = document.getElementById('toggle-playstore');
        const box = document.getElementById('playstore-url-box');
        const input = document.getElementById('playstore-url-input');
        if (toggle && box) {
            toggle.addEventListener('change', function () {
                if (this.checked) {
                    box.classList.remove('hidden');
                    if (input) input.focus();
                } else {
                    box.classList.add('hidden');
                }
            });
        }

        // Upload APK Progress Bar
        const form = document.getElementById('form-upload-apk');
        if (form) {
            const fileInput = document.getElementById('apk_file');
            const submitBtn = document.getElementById('btn-submit-apk');
            const progressContainer = document.getElementById('apk-upload-progress-container');
            const progressSpinner = document.getElementById('apk-progress-spinner');
            const progressBar = document.getElementById('apk-progress-bar');
            const progressPercent = document.getElementById('apk-progress-percent');
            const progressStatus = document.getElementById('apk-progress-status');
            const progressBytes = document.getElementById('apk-progress-bytes');
            const progressSpeed = document.getElementById('apk-progress-speed');
            const errorAlert = document.getElementById('apk-upload-error-alert');
            const errorText = document.getElementById('apk-upload-error-text');

            form.addEventListener('submit', function (e) {
                if (!fileInput.files || fileInput.files.length === 0) return;

                e.preventDefault();
                const file = fileInput.files[0];

                function formatBytes(bytes) {
                    if (!bytes || bytes <= 0) return '0 B';
                    const k = 1024;
                    const sizes = ['B', 'KB', 'MB', 'GB'];
                    const i = Math.floor(Math.log(bytes) / Math.log(k));
                    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
                }

                // Reset UI & Activate Progress
                if (errorAlert) {
                    errorAlert.hidden = true;
                    errorAlert.classList.add('hidden');
                    errorAlert.style.setProperty('display', 'none', 'important');
                }
                if (progressContainer) {
                    progressContainer.hidden = false;
                    progressContainer.classList.remove('hidden');
                    progressContainer.style.setProperty('display', 'block', 'important');
                }
                if (progressSpinner) {
                    progressSpinner.innerHTML = '<i class="fa-solid fa-spinner fa-spin" style="color: #10b981;"></i>';
                }
                if (progressBar) progressBar.style.width = '0%';
                if (progressPercent) progressPercent.textContent = '0%';
                if (progressStatus) progressStatus.textContent = 'Mengunggah berkas APK...';
                if (progressBytes) progressBytes.textContent = `0 MB / ${formatBytes(file.size)}`;
                if (progressSpeed) progressSpeed.textContent = 'Menghubungkan...';

                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i> Mengunggah...';
                }

                const formData = new FormData(form);
                const xhr = new XMLHttpRequest();
                xhr.open('POST', form.action, true);
                xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
                xhr.setRequestHeader('Accept', 'application/json');

                let lastLoaded = 0;
                let lastTime = Date.now();

                xhr.upload.onprogress = function (event) {
                    if (event.lengthComputable) {
                        const percent = Math.min(100, Math.round((event.loaded / event.total) * 100));
                        if (progressBar) progressBar.style.width = percent + '%';
                        if (progressPercent) progressPercent.textContent = percent + '%';
                        if (progressBytes) progressBytes.textContent = `${formatBytes(event.loaded)} / ${formatBytes(event.total)}`;

                        const now = Date.now();
                        const timeDiff = (now - lastTime) / 1000;
                        if (timeDiff >= 0.5) {
                            const bytesDiff = event.loaded - lastLoaded;
                            const speed = bytesDiff / timeDiff;
                            if (progressSpeed) progressSpeed.textContent = `Kecepatan: ${formatBytes(speed)}/s`;
                            lastLoaded = event.loaded;
                            lastTime = now;
                        }

                        if (percent >= 100) {
                            if (progressStatus) progressStatus.textContent = 'Memverifikasi dan memproses rilis di server...';
                            if (progressSpeed) progressSpeed.textContent = 'Menyimpan...';
                        }
                    }
                };

                xhr.onload = function () {
                    if (xhr.status >= 200 && xhr.status < 300) {
                        if (progressBar) progressBar.style.width = '100%';
                        if (progressPercent) progressPercent.textContent = '100%';
                        if (progressStatus) progressStatus.textContent = 'Berhasil diunggah! Memuat ulang halaman...';
                        setTimeout(function () {
                            window.location.reload();
                        }, 800);
                    } else {
                        let msg = 'Gagal mengunggah berkas APK.';
                        try {
                            const resp = JSON.parse(xhr.responseText);
                            if (resp.message) {
                                msg = resp.message;
                            } else if (resp.errors && resp.errors.apk_file) {
                                msg = resp.errors.apk_file[0];
                            }
                        } catch (_) {
                            if (xhr.status === 413) {
                                msg = 'Ukuran berkas melebihi batas maksimum unggahan server (HTTP 413 Payload Too Large).';
                            }
                        }
                        if (errorText) errorText.textContent = msg;
                        if (errorAlert) {
                            errorAlert.hidden = false;
                            errorAlert.classList.remove('hidden');
                            errorAlert.style.setProperty('display', 'block', 'important');
                        }
                        if (progressSpinner) progressSpinner.innerHTML = '';
                        if (progressContainer) {
                            progressContainer.hidden = true;
                            progressContainer.classList.add('hidden');
                            progressContainer.style.setProperty('display', 'none', 'important');
                        }
                        if (submitBtn) {
                            submitBtn.disabled = false;
                            submitBtn.innerHTML = '<i class="fa-solid fa-upload mr-1"></i> Unggah Berkas APK';
                        }
                    }
                };

                xhr.onerror = function () {
                    if (errorText) errorText.textContent = 'Terjadi kesalahan jaringan atau koneksi terputus saat mengunggah.';
                    if (errorAlert) {
                        errorAlert.hidden = false;
                        errorAlert.classList.remove('hidden');
                        errorAlert.style.setProperty('display', 'block', 'important');
                    }
                    if (progressSpinner) progressSpinner.innerHTML = '';
                    if (progressContainer) {
                        progressContainer.hidden = true;
                        progressContainer.classList.add('hidden');
                        progressContainer.style.setProperty('display', 'none', 'important');
                    }
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = '<i class="fa-solid fa-upload mr-1"></i> Unggah Berkas APK';
                    }
                };

                xhr.send(formData);
            });
        }
    });
</script>
@endpush