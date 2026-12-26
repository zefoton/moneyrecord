@extends('layouts.admin')

@section('title', 'Server Email & SMTP')
@section('page-title', 'Server Email & SMTP')

@section('content')

    <div class="grid-2 items-start">
        <div>
            <form method="POST" action="{{ route('admin.email.config') }}" class="card max-860">
                @csrf
                @method('PUT')

                <div class="card-head"><h2 class="font-semibold">Konfigurasi Provider</h2></div>
                <div class="card-body">
                    <div class="grid-2">
                        <div class="field m-0">
                            <label class="label" for="mail_provider">Penyedia <span class="req">*</span></label>
                            <select id="mail_provider" name="mail_provider" class="select" required>
                                @foreach ($providers as $key => $label)
                                    <option value="{{ $key }}" @selected(old('mail_provider', $config['provider']) === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field m-0">
                            <label class="label" for="mail_from_address">Alamat pengirim <span class="req">*</span></label>
                            <input type="email" id="mail_from_address" name="mail_from_address" class="input" required maxlength="190"
                                   value="{{ old('mail_from_address', $config['from_address']) }}"
                                   placeholder="noreply@domainmu.id">
                            @error('mail_from_address')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="field">
                        <label class="label" for="mail_from_name">Nama pengirim <span class="req">*</span></label>
                        <input type="text" id="mail_from_name" name="mail_from_name" class="input" required maxlength="120"
                               value="{{ old('mail_from_name', $config['from_name']) }}"
                               placeholder="Money Record">
                        @error('mail_from_name')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid-2">
                        <div class="field m-0">
                            <label class="label" for="mail_host">Host SMTP <span class="req">*</span></label>
                            <input type="text" id="mail_host" name="mail_host" class="input" required maxlength="255"
                                   value="{{ old('mail_host', $config['host']) }}"
                                   placeholder="smtp-anda.provider.com">
                            @error('mail_host')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="grid-2 sys-tight">
                            <div class="field m-0">
                                <label class="label" for="mail_port">Port <span class="req">*</span></label>
                                <input type="number" id="mail_port" name="mail_port" class="input sys-auto-width" required min="1" max="65535"
                                       value="{{ old('mail_port', $config['port']) }}">
                                @error('mail_port')
                                    <p class="field-error">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="field m-0">
                                <label class="label" for="mail_encryption">Enkripsi <span class="req">*</span></label>
                                <select id="mail_encryption" name="mail_encryption" class="select" required>
                                    @foreach (['tls' => 'TLS (disarankan)', 'ssl' => 'SSL', 'none' => 'Tanpa enkripsi'] as $key => $label)
                                        <option value="{{ $key }}" @selected(old('mail_encryption', $config['encryption']) === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="grid-2">
                        <div class="field m-0">
                            <label class="label" for="mail_username">Username</label>
                            <input type="text" id="mail_username" name="mail_username" class="input" maxlength="255"
                                   value="{{ old('mail_username', $config['username']) }}"
                                   placeholder="Biasanya alamat pengirim">
                        </div>
                        <div class="field m-0">
                            <label class="label" for="mail_password">Password / API key</label>
                            <input type="password" id="mail_password" name="mail_password" class="input" maxlength="255"
                                   value="" autocomplete="new-password"
                                   placeholder="Kosongkan untuk menyimpan nilai lama">
                            <p class="field-hint">Kredensial tidak pernah ditampilkan kembali; kosongkan jika tidak berubah.</p>
                        </div>
                    </div>

                    <div class="field-hint mt-3">
                        Preset penyedia mengisi host/port otomatis: Brevo = smtp-relay.brevo.com:587,
                        Mailgun = smtp.mailgun.org:587, Resend = smtp.resend.com:587,
                        Postmark = smtp.postmarkapp.com:587.
                    </div>

                    <div class="field mt-4 pt-3 border-t">
                        <label class="check-line" for="require_email_verification">
                            <input type="checkbox" id="require_email_verification" name="require_email_verification" value="1"
                                   @checked(old('require_email_verification', $requireEmailVerification ?? false))>
                            <span>Wajibkan Konfirmasi / Verifikasi Email (OTP) saat Pendaftaran</span>
                        </label>
                        <p class="field-hint">
                            Default: <strong>Nonaktif</strong>. Jika nonaktif, pengguna baru yang mendaftar dapat langsung masuk ke aplikasi tanpa verifikasi OTP email.
                        </p>
                    </div>
                </div>

                <div class="modal-foot">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Simpan Konfigurasi
                    </button>
                </div>
            </form>

            <form method="POST" action="{{ route('admin.email.test') }}" class="card mt-4 max-860">
                @csrf
                <div class="card-head"><h2 class="font-semibold">Tes Kirim</h2></div>
                <div class="card-body">
                    <p class="sys-subhead text-muted mb-3">
                        Status saat ini: @if ($configured)
                            <span class="badge badge-income">Terkonfigurasi</span>
                        @else
                            <span class="badge badge-warning">Belum lengkap</span>
                        @endif
                    </p>
                    <div class="field m-0">
                        <label class="label" for="to">Alamat email tujuan <span class="req">*</span></label>
                        <input type="email" id="to" name="to" class="input" required maxlength="190"
                               placeholder="kamu@contoh.com">
                        @error('to')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                <div class="modal-foot">
                    <button type="submit" class="btn btn-secondary">
                        <i class="fa-solid fa-paper-plane" aria-hidden="true"></i> Kirim Email Uji
                    </button>
                </div>
            </form>
        </div>

        <div class="card">
            <div class="card-head"><h2 class="font-semibold">Riwayat Email Terakhir</h2></div>
            <div class="card-body sys-pad-inline-0">
                @if ($recentLogs->isEmpty())
                    <p class="text-muted sys-subhead">Belum ada email yang tercatat.</p>
                @else
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Waktu</th>
                                    <th>Penerima</th>
                                    <th>Subjek</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($recentLogs as $log)
                                    <tr>
                                        <td class="sys-nowrap-cell text-muted">{{ $log->created_at->diffForHumans() }}</td>
                                        <td class="sys-nowrap-cell">{{ $log->recipient }}</td>
                                        <td class="sys-break-cell">{{ $log->subject }}</td>
                                        <td>
                                            @if ($log->status === 'sent')
                                                <span class="badge badge-income">Terkirim</span>
                                            @else
                                                <span class="badge badge-expense">Gagal</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection