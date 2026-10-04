@extends('layouts.app')

@section('title', 'Pengaturan Telegram')
@section('page-title', 'Notifikasi Telegram')
@section('page-subtitle', 'Terima pengingat jatuh tempo lewat bot milikmu sendiri')

@section('content')
    <a href="{{ route('settings.index') }}" class="btn btn-ghost btn-sm mb-4">
        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Pengaturan
    </a>

    @php
        $tone = match ($setting?->status) {
            'ok'      => 'success',
            'invalid_token', 'chat_not_found', 'missing_token' => 'error',
            null, 'unknown', 'not_configured' => 'warning',
            default  => 'warning',
        };
    @endphp

    @if ($setting && $setting->status !== 'unknown' && $setting->status !== null)
        <div class="alert alert-{{ $tone }} mb-4" role="status">
            <i class="fa-solid {{ $setting->status === 'ok' ? 'fa-circle-check' : 'fa-circle-exclamation' }} alert-icon" aria-hidden="true"></i>
            <div>
                <strong>{{ $setting->status === 'ok' ? 'Telegram tersambung' : 'Telegram belum siap' }}</strong>
                @if ($setting->status_message)<br>{{ $setting->status_message }}@endif
                @if ($setting->bot_username)<br>Bot: <code>@{{ $setting->bot_username }}</code>@endif
            </div>
        </div>
    @endif

    <div class="grid-2">
        <div class="card">
            <div class="card-head"><h2 class="font-semibold">Konfigurasi Bot</h2></div>
            <div class="card-body">
                <form method="POST" action="{{ route('settings.telegram.save') }}">
                    @csrf
                    @method('PUT')

                    <div class="field">
                        <label class="switch">
                            <input type="checkbox" name="enabled" value="1"
                                   @checked(old('enabled', $setting?->enabled))>
                            <span class="switch-track"></span>
                            <span class="font-semibold">Aktifkan Notifikasi</span>
                        </label>
                    </div>

                    <div class="field">
                        <label class="label" for="bot_token">Bot Token</label>
                        <input type="password" id="bot_token" name="bot_token" class="input"
                               value="" autocomplete="off"
                               placeholder="{{ $setting?->bot_token ? 'Tersimpan — biarkan kosong untuk mempertahankan' : '123456789:ABCdefGHI...' }}">
                        <p class="field-hint">Didapat dari @BotFather di Telegram. Disimpan terenkripsi.</p>
                        @error('bot_token')<p class="field-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="field">
                        <label class="label" for="chat_id">Chat ID</label>
                        <input type="text" id="chat_id" name="chat_id" class="input"
                               value="{{ old('chat_id', $setting?->chat_id) }}" placeholder="123456789">
                        <p class="field-hint">
                            Kirim satu pesan ke botmu, lalu buka
                            <code>api.telegram.org/bot&lt;TOKEN&gt;/getUpdates</code> dan salin angka pada bagian "chat".
                        </p>
                        @error('chat_id')<p class="field-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="field">
                        <label class="label" for="reminder_days_before">Pengingat Mulai Dari</label>
                        <select id="reminder_days_before" name="reminder_days_before" class="select">
                            @foreach ([0 => 'Hari yang sama', 1 => '1 hari sebelum', 2 => '2 hari sebelum', 3 => '3 hari sebelum', 7 => '1 minggu sebelum'] as $v => $l)
                                <option value="{{ $v }}" @selected((int) old('reminder_days_before', $setting?->reminder_days_before ?? 3) === $v)>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="card card-pad" style="box-shadow:none;background:var(--bg)">
                        <p class="font-semibold mb-3 text-sm">Notifikasi yang dikirim</p>

                        <label class="checkbox mb-3">
                            <input type="checkbox" name="alert_due_date" value="1" @checked(old('alert_due_date', $setting?->alert_due_date ?? true))>
                            <span class="text-sm">Pengingat sebelum jatuh tempo</span>
                        </label>

                        <label class="checkbox mb-3">
                            <input type="checkbox" name="alert_overdue" value="1" @checked(old('alert_overdue', $setting?->alert_overdue ?? true))>
                            <span class="text-sm">Peringatan kalau sudah lewat jatuh tempo</span>
                        </label>

                        <label class="checkbox">
                            <input type="checkbox" name="alert_budget" value="1" @checked(old('alert_budget', $setting?->alert_budget ?? true))>
                            <span class="text-sm">Peringatan anggaran hampir habis</span>
                        </label>
                    </div>

                    <div class="flex gap-2 flex-wrap">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-check" aria-hidden="true"></i> Simpan
                        </button>
                        <button type="button" class="btn btn-secondary" id="test-telegram">
                            <i class="fa-solid fa-paper-plane" aria-hidden="true"></i> Kirim Pesan Tes
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-head"><h2 class="font-semibold">Cara Setup</h2></div>
            <div class="card-body">
                <ol class="grid-2" style="padding-inline-start:20px;gap:16px;color:var(--text-muted);font-size:.9rem">
                    <li>
                        <strong class="text-center">Buat bot-nya.</strong><br>
                        Buka Telegram, cari <code>@BotFather</code>, kirim <code>/newbot</code>,
                        lalu ikuti petunjuknya sampai kamu dapat token.
                    </li>
                    <li>
                        <strong>Mulai chat dengan bot.</strong><br>
                        Buka chat baru dengan bot kamu, lalu kirim pesan apa saja, misalnya "halo".
                    </li>
                    <li>
                        <strong>Ambil Chat ID.</strong><br>
                        Buka di browser:
                        <code>https://api.telegram.org/botTOKENMU/getUpdates</code><br>
                        Cari bagian <code>"chat"</code>, salin angkanya.
                    </li>
                    <li>
                        <strong>Tempel dan tes.</strong><br>
                        Isi Bot Token dan Chat ID di formulir, klik Simpan, lalu tekan
                        "Kirim Pesan Tes" untuk memastikan semuanya benar.
                    </li>
                </ol>

                <div class="alert alert-info mt-4">
                    <i class="fa-solid fa-shield-halved alert-icon" aria-hidden="true"></i>
                    <div>
                        Token bot disimpan terenkripsi di database kami. Jangan pernah
                        membagikannya kepada siapa pun, termasuk kepada kami.
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
document.addEventListener('DOMContentLoaded', function () {
    const App = window.MoneyRecord;

    document.getElementById('test-telegram')?.addEventListener('click', async function () {
        const btn = this;
        const original = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Mengirim…';

        const { ok, data } = await App.request('/pengaturan/telegram/test', { method: 'POST', body: {} });

        btn.disabled = false;
        btn.innerHTML = original;

        if (data) {
            App.toast(data.message, data.ok ? 'success' : 'error', data.ok ? 4000 : 9000);
        } else if (!ok) {
            App.toast('Gagal menghubungi server.', 'error');
        }
    });
});
</script>
@endpush
