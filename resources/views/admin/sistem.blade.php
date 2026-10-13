@extends('layouts.admin')

@section('title', 'Perkakas Sistem')
@section('page-title', 'Perkakas Sistem')

@section('content')
    @php
        $dirPath = $backups->directory();
        $writable = is_writable($dirPath) || (is_dir($dirPath) ? true : @mkdir($dirPath, 0775, true));
    @endphp

    {{-- ---------- status strip ---------- --}}
    <div class="admin-kpi mb-4">
        <div class="stat {{ $maintenance ? 'stat-warning' : 'stat-income' }}">
            <div class="stat-label">Mode Pemeliharaan</div>
            <p class="stat-value">{{ $maintenance ? 'AKTIF' : 'Nonaktif' }}</p>
            <p class="stat-meta">
                {{ $maintenance ? 'Semua pengguna melihat halaman 503' : 'Aplikasi berjalan normal' }}
            </p>
        </div>

        <div class="stat {{ $lastStatus === 'failed' ? 'stat-expense' : 'stat-brand' }}">
            <div class="stat-label">Backup Terakhir</div>
            <p class="stat-value">{{ $lastFile ?: '—' }}</p>
            <p class="stat-meta">
                @if ($lastRun)
                    {{ \Illuminate\Support\Carbon::parse($lastRun)->isoFormat('DD MMM, HH:mm') }}
                    &middot; {{ $lastStatus === 'failed' ? 'gagal' : 'berhasil' }}
                @else
                    Belum pernah berjalan
                @endif
            </p>
        </div>

        <div class="stat stat-info">
            <div class="stat-label">Antrean Pekerjaan</div>
            <p class="stat-value">{{ collect($queuePending)->sum() }}</p>
            <p class="stat-meta">
                {{ count($failed) }} gagal
                &middot; <a href="{{ route('admin.sistem.queue') }}" class="text-brand">lihat</a>
            </p>
        </div>

        <div class="stat stat-violet">
            <div class="stat-label">Penyimpanan Lokal</div>
            <p class="stat-value">{{ count($logs) }} file</p>
            <p class="stat-meta" title="{{ $dirPath }}">
                {{ $dirPath }}
            </p>
        </div>
    </div>

    @if ($lastError && $lastStatus === 'failed')
        <div class="alert alert-error mb-4" role="alert">
            <i class="fa-solid fa-circle-exclamation alert-icon" aria-hidden="true"></i>
            <div>Backup terakhir gagal: <code>{{ $lastError }}</code></div>
        </div>
    @endif

    @if (! $writable)
        <div class="alert alert-warning mb-4" role="alert">
            <i class="fa-solid fa-triangle-exclamation alert-icon" aria-hidden="true"></i>
            <div>Direktori <code>{{ $dirPath }}</code> tidak bisa ditulis oleh container.</div>
        </div>
    @endif

    <div class="grid-2 mb-4">

        {{-- ---------- backup ---------- --}}
        <div class="card">
            <div class="card-head">
                <h2 class="font-semibold"><i class="fa-solid fa-database" aria-hidden="true"></i> Backup Database</h2>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.sistem.backup.run') }}" class="mb-4">
                    @csrf
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-play" aria-hidden="true"></i> Backup Sekarang
                    </button>
                </form>

                <form method="POST" action="{{ route('admin.sistem.backup.config') }}">
                    @csrf
                    @method('PUT')

                    <h3 class="font-semibold mb-2 text-muted sys-subhead">Jadwal Otomatis</h3>
                    <label class="switch mb-3">
                        <input type="checkbox" name="backup_enabled" value="1"
                               @checked((bool) \App\Models\Setting::get('backup.enabled', true))>
                        <span class="switch-track" aria-hidden="true"></span>
                        <span>Backup otomatis aktif</span>
                    </label>

                    <div class="grid-2 sys-schedule-grid">
                        <div class="field">
                            <label class="label" for="backup-hour">Jam (TZ aplikasi)</label>
                            <select id="backup-hour" name="backup_hour" class="select">
                                @for ($h = 0; $h <= 23; $h++)
                                    <option value="{{ $h }}" @selected((int) \App\Models\Setting::get('backup.hour', 3) === $h)>
                                        {{ sprintf('%02d:00', $h) }}
                                    </option>
                                @endfor
                            </select>
                        </div>
                        <div class="field">
                            <label class="label" for="backup-retention">Retensi lokal (hari/file)</label>
                            <input id="backup-retention" name="backup_retention" type="number" min="0" max="365"
                                   class="input" value="{{ (int) \App\Models\Setting::get('backup.retention', 7) }}">
                            <p class="field-hint">File lokal terlama di atas batas akan dipangkas otomatis.</p>
                        </div>
                    </div>

                    <hr class="my-4 sys-hr-dim">

                    <h3 class="font-semibold mb-2 text-muted sys-subhead">
                        Penyimpanan S3-compatible (AWS / Cloudflare R2 / lainnya)
                    </h3>
                    <p class="field-hint mb-3">
                        Upload setiap backup lokal ke bucket. Kosongkan key/secret untuk mempertahankan nilai lama.
                    </p>

                    <label class="switch mb-3">
                        <input type="checkbox" name="backup_s3_enabled" value="1"
                               @checked((bool) \App\Models\Setting::get('backup.s3_enabled', false))>
                        <span class="switch-track" aria-hidden="true"></span>
                        <span>Upload ke S3 aktif</span>
                    </label>

                    <div class="field">
                        <label class="label" for="s3-endpoint">Endpoint (untuk R2/MinIO)</label>
                        <input id="s3-endpoint" name="backup_s3_endpoint" type="url" class="input"
                               placeholder="https://xxx.r2.cloudflarestorage.com"
                               value="{{ \App\Models\Setting::get('backup.s3_endpoint', '') }}">
                    </div>

                    <div class="grid-2">
                        <div class="field">
                            <label class="label" for="s3-region">Region</label>
                            <input id="s3-region" name="backup_s3_region" type="text" class="input"
                                   value="{{ \App\Models\Setting::get('backup.s3_region', 'auto') }}">
                        </div>
                        <div class="field">
                            <label class="label" for="s3-bucket">Bucket <span class="req">*</span></label>
                            <input id="s3-bucket" name="backup_s3_bucket" type="text" class="input"
                                   value="{{ \App\Models\Setting::get('backup.s3_bucket', '') }}">
                        </div>
                    </div>

                    <div class="field">
                        <label class="label" for="s3-prefix">Prefix folder (opsional)</label>
                        <input id="s3-prefix" name="backup_s3_prefix" type="text" class="input"
                               placeholder="moneyrecord/backups" value="{{ \App\Models\Setting::get('backup.s3_prefix', '') }}">
                    </div>

                    <div class="grid-2">
                        <div class="field">
                            <label class="label" for="s3-key">Access Key ID</label>
                            <input id="s3-key" name="backup_s3_key" type="text" class="input"
                                   autocomplete="off" value="{{ \App\Models\Setting::get('backup.s3_key', '') }}">
                        </div>
                        <div class="field">
                            <label class="label" for="s3-secret">Secret Key (kosong = biarkan lama)</label>
                            <input id="s3-secret" name="backup_s3_secret" type="password" class="input"
                                   autocomplete="new-password">
                        </div>
                    </div>

                    <div class="modal-foot sys-pad-inline-0">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Simpan Pengaturan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="flex sys-stack">

            {{-- ---------- cache ---------- --}}
            <div class="card">
                <div class="card-head">
                    <h2 class="font-semibold"><i class="fa-solid fa-broom" aria-hidden="true"></i> Bersihkan Cache</h2>
                </div>
                <div class="card-body">
                    <p class="field-hint mb-3">
                        Membersihkan cache config, route, view, event, dan aplikasi
                        (<code>optimize:clear</code>).
                    </p>
                    <form method="POST" action="{{ route('admin.sistem.cache.clear') }}">
                        @csrf
                        <button type="submit" class="btn btn-secondary">
                            <i class="fa-solid fa-eraser" aria-hidden="true"></i> Bersihkan Semua Cache
                        </button>
                    </form>
                </div>
            </div>

            {{-- ---------- maintenance ---------- --}}
            <div class="card">
                <div class="card-head">
                    <h2 class="font-semibold"><i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i>
                        Mode Pemeliharaan</h2>
                </div>
                <div class="card-body">
                    @if ($maintenance)
                        <div class="alert alert-warning mb-3" role="status">
                            <i class="fa-solid fa-triangle-exclamation alert-icon" aria-hidden="true"></i>
                            <div>
                                Sedang <strong>AKTIF</strong>. Semua pengguna melihat halaman "Sedang Perbaikan".
                                Kamu dapat terus bekerja karena kamu membuka tautan bypass tadi.
                            </div>
                        </div>
                        <form method="POST" action="{{ route('admin.sistem.maintenance') }}">
                            @csrf
                            <button type="submit" class="btn btn-primary">
                                <i class="fa-solid fa-play" aria-hidden="true"></i> Matikan &amp; Buka Akses
                            </button>
                        </form>
                    @else
                        <p class="field-hint mb-3">
                            Menyalakan ini menampilkan halaman 503 kepada semua pengguna. Hanya kamu yang bisa
                            terus mengakses aplikasi setelah membuka tautan khusus yang ditampilkan sekali saja
                            pada notifikasi sukses.
                        </p>
                        <form method="POST" action="{{ route('admin.sistem.maintenance') }}"
                              data-confirm="Aktifkan mode pemeliharaan? Semua pengguna akan melihat halaman 'Sedang Perbaikan' sampai kamu mematikannya."
                              data-confirm-title="Mode Pemeliharaan"
                              data-confirm-text="Ya, aktifkan"
                              data-confirm-danger="true">
                            @csrf
                            <button type="submit" class="btn btn-danger">
                                <i class="fa-solid fa-lock" aria-hidden="true"></i> Aktifkan Mode Pemeliharaan
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            {{-- ---------- recent backup attempts ---------- --}}
            <div class="card">
                <div class="card-head">
                    <h2 class="font-semibold">Riwayat Percobaan Backup</h2>
                </div>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                        <tr>
                            <th>File</th>
                            <th>Tujuan</th>
                            <th>Status</th>
                            <th>Waktu</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse ($backupLogs as $entry)
                            <tr>
                                <td class="text-muted sys-break-cell-narrow">{{ $entry->file_name ?: '(tanpa file)' }}</td>
                                <td><span class="badge {{ $entry->location === 's3' ? 'badge-info' : 'badge' }}">{{ $entry->location }}</span></td>
                                <td>
                                    @if ($entry->status === 'success')
                                        <span class="badge badge-income">berhasil</span>
                                    @else
                                        <span class="badge badge-warning" title="{{ $entry->error }}">gagal</span>
                                    @endif
                                </td>
                                <td class="text-muted">{{ $entry->created_at->isoFormat('DD MMM, HH:mm') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted">Belum ada percobaan.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- ---------- local backup files ---------- --}}
    <div class="card">
        <div class="card-head">
            <h2 class="font-semibold">File Backup Lokal
                <span class="badge">{{ $dirPath }}</span>
            </h2>
            <div class="card-actions">
                <button type="button" class="btn btn-secondary btn-sm" data-open-modal="backup-upload-restore">
                    <i class="fa-solid fa-upload" aria-hidden="true"></i> Unggah & Pulihkan
                </button>
            </div>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>File</th>
                    <th>Ukuran</th>
                    <th>Tanggal</th>
                    <th class="sys-right">Aksi</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($logs as $file)
                    <tr>
                        <td class="text-muted sys-break-cell-narrow">{{ $file['name'] }}</td>
                        <td>{{ \App\Support\Money::bytes($file['size']) }}</td>
                        <td class="text-muted">
                            {{ \Illuminate\Support\Carbon::createFromTimestamp($file['modified'])->isoFormat('DD MMM YYYY, HH:mm') }}
                        </td>
                        <td class="actions">
                            <form method="POST" action="{{ route('admin.sistem.backup.restore', $file['name']) }}"
                                  data-confirm="PERINGATAN: Memulihkan database dari file &quot;{{ $file['name'] }}&quot; akan menimpa seluruh data saat ini. Lanjutkan restore?"
                                  data-confirm-title="Pulihkan Database"
                                  data-confirm-text="Ya, Pulihkan Sekarang"
                                  data-confirm-danger="true">
                                @csrf
                                <button type="submit" class="btn btn-ghost btn-icon btn-sm text-warning"
                                        title="Pulihkan {{ $file['name'] }}"
                                        aria-label="Pulihkan {{ $file['name'] }}">
                                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                                </button>
                            </form>
                            <a href="{{ route('admin.sistem.backup.download', $file['name']) }}"
                               class="btn btn-ghost btn-icon btn-sm"
                               title="Unduh {{ $file['name'] }}"
                               aria-label="Unduh {{ $file['name'] }}">
                                <i class="fa-solid fa-download" aria-hidden="true"></i>
                            </a>
                            <form method="POST" action="{{ route('admin.sistem.backup.destroy', $file['name']) }}"
                                  data-confirm="Hapus file backup &quot;{{ $file['name'] }}&quot;? Tindakan ini permanen."
                                  data-confirm-title="Hapus Backup"
                                  data-confirm-text="Ya, hapus file"
                                  data-confirm-danger="true">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-ghost btn-icon btn-sm text-expense"
                                        aria-label="Hapus {{ $file['name'] }}">
                                    <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-muted">Belum ada file backup. Jalankan "Backup Sekarang".</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ---------- Modal Upload & Restore ---------- --}}
    <div class="modal-backdrop" id="backup-upload-restore" hidden>
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="bur-title">
            <div class="modal-head">
                <h3 id="bur-title" class="font-semibold text-lg">Unggah & Pulihkan Database</h3>
                <button type="button" class="btn btn-ghost btn-icon btn-sm" data-close-modal aria-label="Tutup">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>
            <form method="POST" action="{{ route('admin.sistem.backup.upload_restore') }}" enctype="multipart/form-data"
                  data-confirm="PERINGATAN: Memulihkan database dari file unggahan akan menimpa seluruh data saat ini. Lanjutkan restore?"
                  data-confirm-title="Pulihkan Database"
                  data-confirm-text="Ya, Pulihkan Sekarang"
                  data-confirm-danger="true">
                @csrf
                <div class="modal-body space-y-4">
                    <p class="text-sm text-muted">
                        Pilih file backup (format <code>.sql</code> atau <code>.sql.gz</code>) dari komputer Anda untuk memulihkan seluruh data database.
                    </p>
                    <div class="form-group">
                        <label class="label" for="backup-upload-input">Pilih File Backup</label>
                        <input type="file" id="backup-upload-input" name="backup_file" accept=".sql,.gz,.sql.gz" required class="input">
                    </div>
                </div>
                <div class="modal-foot">
                    <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
                    <button type="submit" class="btn btn-warning">
                        <i class="fa-solid fa-rotate-left" aria-hidden="true"></i> Pulihkan Database
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection