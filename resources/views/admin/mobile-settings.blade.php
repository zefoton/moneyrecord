@extends('layouts.admin')

@section('title', 'Aplikasi Mobile')
@section('page-title', 'Pengaturan Aplikasi Mobile')

@section('content')
    {{-- Status Strip KPI --}}
    <div class="admin-kpi mb-4">
        <div class="stat stat-brand">
            <div class="stat-label">Versi Rilis APK</div>
            <p class="stat-value">v{{ $config['apk_version'] }}</p>
            <p class="stat-meta">{{ $config['apk_filename'] }}</p>
        </div>

        <div class="stat stat-info">
            <div class="stat-label">Ukuran Berkas</div>
            <p class="stat-value">{{ $config['apk_size'] }}</p>
            <p class="stat-meta">{{ $config['apk_uploaded_at'] ? \Illuminate\Support\Carbon::parse($config['apk_uploaded_at'])->isoFormat('DD MMM YYYY, HH:mm') : 'Bawaan Sistem' }}</p>
        </div>

        <div class="stat {{ $config['enable_playstore'] ? 'stat-income' : 'stat-neutral' }}">
            <div class="stat-label">Google Play Store</div>
            <p class="stat-value">{{ $config['enable_playstore'] ? 'AKTIF' : 'Nonaktif' }}</p>
            <p class="stat-meta">{{ $config['enable_playstore'] ? 'Tautan tampil di halaman download' : 'Hanya download APK langsung' }}</p>
        </div>

        <div class="stat {{ $config['force_update'] ? 'stat-warning' : 'stat-neutral' }}">
            <div class="stat-label">Pembaruan Wajib</div>
            <p class="stat-value">{{ $config['force_update'] ? 'AKTIF' : 'Nonaktif' }}</p>
            <p class="stat-meta">Versi Min: v{{ $config['min_version'] }}</p>
        </div>
    </div>

    @if (session('status'))
        <div class="alert alert-success mb-4" role="alert">
            <i class="fa-solid fa-circle-check alert-icon" aria-hidden="true"></i>
            <div>{{ session('status') }}</div>
        </div>
    @endif

    <form action="{{ route('admin.mobile.update') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="grid-2 items-start mb-4">
            {{-- Kartu Kiri: Endpoint API & Versi Aplikasi --}}
            <div class="card">
                <div class="card-head">
                    <h2 class="font-semibold"><i class="fa-solid fa-server" aria-hidden="true"></i> Jalur API &amp; Kontrol Versi</h2>
                </div>
                <div class="card-body">
                    <div class="field">
                        <label class="label" for="api_base_url">Base URL API Mobile <span class="req">*</span></label>
                        <input type="url" id="api_base_url" name="api_base_url" class="input" required
                               value="{{ old('api_base_url', $config['api_base_url']) }}"
                               placeholder="http://127.0.0.1:9797/api/mobile-v1">
                        <p class="field-hint">Alamat root endpoint yang dihubungi oleh aplikasi mobile untuk sinkronisasi.</p>
                        @error('api_base_url')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="field">
                        <label class="label" for="api_path">Path Prefix API <span class="req">*</span></label>
                        <input type="text" id="api_path" name="api_path" class="input" required
                               value="{{ old('api_path', $config['api_path']) }}"
                               placeholder="/api/mobile-v1">
                        @error('api_path')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="field">
                        <label class="label" for="min_version">Versi Minimum Aplikasi (SemVer) <span class="req">*</span></label>
                        <input type="text" id="min_version" name="min_version" class="input" required
                               value="{{ old('min_version', $config['min_version']) }}"
                               placeholder="1.3.0">
                        <p class="field-hint">Format <code>MAJOR.MINOR.PATCH</code> (contoh: <code>1.3.0</code>).</p>
                        @error('min_version')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="field mb-0">
                        <label class="check-line" for="force_update">
                            <input type="checkbox" id="force_update" name="force_update" value="1"
                                   @checked(old('force_update', $config['force_update']))>
                            <span>Aktifkan Pembaruan Wajib (Force Update)</span>
                        </label>
                        <p class="field-hint">Pengguna dengan versi aplikasi di bawah versi minimum wajib memperbarui aplikasi sebelum dapat mengakses data.</p>
                    </div>

                    <div class="field mt-3">
                        <label class="label" for="update_message">Pesan Peringatan Update</label>
                        <textarea id="update_message" name="update_message" class="input textarea" rows="3" required
                                  placeholder="Versi aplikasi Anda sudah usang. Silakan perbarui aplikasi untuk melanjutkan.">{{ old('update_message', $config['update_message']) }}</textarea>
                        @error('update_message')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            {{-- Kartu Kanan: Integrasi Google Play Store & Unggah Berkas APK --}}
            <div>
                {{-- Play Store Card --}}
                <div class="card mb-4">
                    <div class="card-head">
                        <h2 class="font-semibold"><i class="fa-brands fa-google-play" aria-hidden="true"></i> Google Play Store</h2>
                    </div>
                    <div class="card-body">
                        <label class="check-line" for="toggle-playstore">
                            <input type="checkbox" id="toggle-playstore" name="enable_playstore" value="1"
                                   @checked(old('enable_playstore', $config['enable_playstore']))>
                            <span>Tampilkan Tombol Google Play Store di Web</span>
                        </label>
                        <p class="field-hint">Aktifkan hanya jika aplikasi sudah lolos peninjauan dan tayang di Google Play Store.</p>

                        <div id="playstore-url-box" class="field mt-3 {{ old('enable_playstore', $config['enable_playstore']) ? '' : 'hidden' }}">
                            <label class="label" for="playstore-url-input">URL Tautan Google Play Store</label>
                            <input type="url" id="playstore-url-input" name="playstore_url" class="input"
                                   value="{{ old('playstore_url', $config['playstore_url']) }}"
                                   placeholder="https://play.google.com/store/apps/details?id=com.bezn.moneyrecord.mr_mobile">
                            <p class="field-hint">Tautan ini akan langsung membuka halaman aplikasi di Google Play Store.</p>
                            @error('playstore_url')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                {{-- Upload APK Card --}}
                <div class="card">
                    <div class="card-head">
                        <h2 class="font-semibold"><i class="fa-solid fa-file-arrow-up" aria-hidden="true"></i> Berkas Rilis APK Android</h2>
                    </div>
                    <div class="card-body">
                        <div class="p-3 mb-3 border rounded flex items-center justify-between" style="background: var(--surface-elev, #1a1a22); border-color: var(--border);">
                            <div>
                                <div class="font-semibold text-sm">{{ $config['apk_filename'] }}</div>
                                <div class="text-xs text-muted mt-1">
                                    Ukuran: <strong style="color:var(--text)">{{ $config['apk_size'] }}</strong> &middot;
                                    Status: <span class="badge badge-success">Siap Diunduh</span>
                                </div>
                            </div>
                            <a href="{{ route('download.apk') }}" class="btn btn-secondary btn-sm">
                                <i class="fa-solid fa-download"></i> Tes Unduh
                            </a>
                        </div>

                        <div class="field">
                            <label class="label" for="apk_file">Unggah Berkas APK Rilis Baru (.apk)</label>
                            <input type="file" id="apk_file" name="apk_file" accept=".apk" class="input">
                            <p class="field-hint">Pilih berkas <code>.apk</code> hasil rilis Flutter. Berkas otomatis diformat dan disajikan di halaman publik <code>/download</code>.</p>
                            @error('apk_file')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal-foot">
            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Simpan Pengaturan &amp; Unggah APK
            </button>
        </div>
    </form>
@endsection

@push('scripts')
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
    document.addEventListener('DOMContentLoaded', function () {
        const toggle = document.getElementById('toggle-playstore');
        const box = document.getElementById('playstore-url-box');
        const input = document.getElementById('playstore-url-input');
        if (!toggle || !box) return;

        toggle.addEventListener('change', function () {
            if (this.checked) {
                box.classList.remove('hidden');
                if (input) input.focus();
            } else {
                box.classList.add('hidden');
            }
        });
    });
</script>
@endpush
