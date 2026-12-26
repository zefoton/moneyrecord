<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendCampaignJob;
use App\Models\Campaign;
use App\Models\CampaignRecipient;
use App\Models\EmailLog;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserRole;
use App\Services\AdminAudit;
use App\Services\MailService;
use App\Services\SecurityLogger;
use App\Support\MailConfig;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Bagian 3 — Email & Campaign.
 *
 * The provider transport (host/port/credentials/from) is stored in `settings`
 * under the `mail` group and edited here, exactly like the backup S3 keys: a
 * secret password field stays blank and only re-overwrites when retyped.
 * Destructive actions (test send, publishing a campaign) are throttled and
 * audited.
 */
class MailController extends Controller
{
    public function __construct(
        private readonly AdminAudit $audit,
        private readonly SecurityLogger $security,
        private readonly MailService $mail,
    ) {}

    // ------------------------------------------------------- provider config

    public function index(): View
    {
        return view('admin.email', [
            'config'    => MailConfig::config(),
            'providers' => MailConfig::PROVIDERS,
            'presets'   => MailConfig::PRESETS,
            'configured' => MailConfig::isConfigured(),
            'recentLogs' => EmailLog::query()->orderByDesc('created_at')->limit(8)->get(),
            'requireEmailVerification' => (bool) Setting::get('auth.require_email_verification', false),
        ]);
    }

    public function config(Request $request): RedirectResponse
    {
        // Flat underscore names for the same reason as backup: a dotted field
        // makes Laravel treat it as a nested array and "required" goes blind.
        $data = $request->validate([
            'mail_provider'     => ['required', Rule::in(array_keys(MailConfig::PROVIDERS))],
            'mail_host'         => ['required', 'string', 'max:255'],
            'mail_port'         => ['required', 'integer', 'min:1', 'max:65535'],
            'mail_encryption'   => ['required', Rule::in(['tls', 'ssl', 'none'])],
            'mail_username'     => ['nullable', 'string', 'max:255'],
            'mail_password'     => ['nullable', 'string', 'max:255'],
            'mail_from_name'    => ['required', 'string', 'max:120'],
            'mail_from_address' => ['required', 'email', 'max:190'],
        ], [], [
            'mail_provider'     => 'penyedia email',
            'mail_host'         => 'host SMTP',
            'mail_port'         => 'port',
            'mail_encryption'   => 'enkripsi',
            'mail_username'     => 'username',
            'mail_from_name'    => 'nama pengirim',
            'mail_from_address' => 'alamat pengirim',
        ]);

        // Keep-old semantics for the secret.
        $password = $request->filled('mail_password')
            ? $request->input('mail_password')
            : MailConfig::password();

        Setting::set('mail.provider', $data['mail_provider'], 'mail');
        Setting::set('mail.host', $data['mail_host'], 'mail');
        Setting::set('mail.port', (int) $data['mail_port'], 'mail');
        Setting::set('mail.encryption', $data['mail_encryption'], 'mail');
        Setting::set('mail.username', $data['mail_username'] ?? '', 'mail');
        Setting::set('mail.from_name', $data['mail_from_name'], 'mail');
        Setting::set('mail.from_address', $data['mail_from_address'], 'mail');
        Setting::set('auth.require_email_verification', $request->boolean('require_email_verification'), 'auth');

        $row = Setting::query()->firstOrNew(['key' => 'mail.password']);
        $row->group = 'mail';
        $row->value = (string) $password;
        $row->type = 'string';
        $row->is_secret = true;
        $row->save();
        Setting::forgetMemo();

        $this->audit->record($request->user(), 'email.config_updated', null, [], [
            'provider'   => $data['mail_provider'],
            'host'       => $data['mail_host'],
            'port'       => (int) $data['mail_port'],
            'encryption' => $data['mail_encryption'],
        ], 'Konfigurasi email diperbarui.');

        $this->security->fromRequest('email.config_updated', 'success', [
            'provider' => $data['mail_provider'],
            'host'     => $data['mail_host'],
        ]);

        return back()->with('success', 'Konfigurasi email disimpan.');
    }

    public function testSend(Request $request): RedirectResponse
    {
        $request->validate([
            'to' => ['required', 'email', 'max:190'],
        ], [], ['to' => 'alamat tujuan']);

        $result = $this->mail->send(
            $request->input('to'),
            'Email uji — Money Record',
            '<p>Halo! Email ini membuktikan konfigurasi SMTP kamu berfungsi.</p><p>Jika kamu menerima pesan ini, semua akan berjalan dengan baik.</p>',
            template: 'test',
        );

        $this->security->fromRequest('email.test_sent', $result['ok'] ? 'success' : 'failure', [
            'to' => $request->input('to'),
            'error' => $result['ok'] ? null : substr((string) $result['log']->error, 0, 200),
        ]);

        if ($result['ok']) {
            return back()->with('success', 'Email uji terkirim ke '.$request->input('to').'.');
        }

        return back()->with('error', 'Gagal kirim: '.substr((string) $result['log']->error, 0, 300));
    }
}