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

    // ------------------------------------------------------------- campaigns

    public function indexCampaigns(): View
    {
        $campaigns = Campaign::query()
            ->withCount(['recipients as recipients_pending' => fn ($q) => $q->where('status', CampaignRecipient::STATUS_PENDING)])
            ->withCount(['recipients as recipients_opened' => fn ($q) => $q->where('status', CampaignRecipient::STATUS_OPENED)])
            ->with('creator')
            ->orderByDesc('created_at')
            ->get();

        return view('admin.campaigns', [
            'campaigns' => $campaigns,
            'segments'  => Campaign::SEGMENTS,
        ]);
    }

    public function createCampaign(): View
    {
        return view('admin.campaign-form', [
            'campaign' => null,
            'segments' => Campaign::SEGMENTS,
        ]);
    }

    public function storeCampaign(Request $request): RedirectResponse
    {
        $data = $this->validateCampaign($request);

        $recipients = $this->segmentUsers($data['segment']);

        $campaign = Campaign::create([
            'created_by'      => $request->user()->id,
            'subject'         => $data['subject'],
            'body'            => $data['body'],
            'segment'         => $data['segment'],
            'schedule_type'   => $data['schedule_type'],
            'status'          => Campaign::STATUS_QUEUED,
            'scheduled_at'    => $data['schedule_type'] === Campaign::SCHEDULE_LATER
                ? $data['scheduled_at']
                : null,
            'total_recipients' => count($recipients),
        ]);

        DB::transaction(function () use ($campaign, $recipients) {
            foreach ($recipients as $user) {
                CampaignRecipient::create([
                    'campaign_id' => $campaign->id,
                    'user_id'     => $user->id,
                    'email'       => $user->email,
                    'status'      => CampaignRecipient::STATUS_PENDING,
                ]);
            }
        });

        $this->audit->record($request->user(), 'email.campaign_created', $campaign, [], [
            'segment'  => $data['segment'],
            'subject'  => $data['subject'],
            'total'    => count($recipients),
            'schedule' => $data['schedule_type'],
        ], 'Campaign email dibuat: '.$data['subject']);

        $this->security->fromRequest('email.campaign_created', 'success', [
            'segment' => $data['segment'],
            'total'   => count($recipients),
            'schedule' => $data['schedule_type'],
        ]);

        // Immediate campaigns drop into the queue here; scheduled ones wait for
        // the `campaigns:dispatch` scheduler tick (1.12.9).
        if ($data['schedule_type'] === Campaign::SCHEDULE_NOW) {
            SendCampaignJob::dispatch($campaign->id);
        }

        $message = 'Campaign dibuat untuk '.count($recipients).' penerima.';

        return redirect()->route('admin.email.campaigns.show', $campaign)
            ->with('success', $message);
    }

    public function showCampaign(Campaign $campaign): View
    {
        $campaign->load(['recipients' => fn ($q) => $q->with('user')->orderByDesc('created_at')]);

        return view('admin.campaign-show', [
            'campaign'  => $campaign,
            'segments'  => Campaign::SEGMENTS,
        ]);
    }

    public function dispatchCampaign(Request $request, Campaign $campaign): RedirectResponse
    {
        abort_if($campaign->isFinished(), 409, 'Campaign sudah selesai.');

        $campaign->update(['status' => Campaign::STATUS_QUEUED]);

        SendCampaignJob::dispatch($campaign->id);

        $this->audit->record($request->user(), 'email.campaign_dispatched', $campaign, [], [
            'subject' => $campaign->subject,
            'total'   => $campaign->total_recipients,
        ], 'Campaign dikirim manual: '.$campaign->subject);

        $this->security->fromRequest('email.campaign_dispatched', 'success', [
            'campaign' => $campaign->id,
        ]);

        return back()->with('success', 'Campaign masuk antrean pengiriman.');
    }

    public function cancelCampaign(Request $request, Campaign $campaign): RedirectResponse
    {
        abort_if($campaign->isFinished(), 409, 'Campaign sudah selesai.');

        $campaign->update(['status' => Campaign::STATUS_CANCELLED]);

        $this->audit->record($request->user(), 'email.campaign_cancelled', $campaign, [], [
            'subject' => $campaign->subject,
        ], 'Campaign dibatalkan: '.$campaign->subject);

        $this->security->fromRequest('email.campaign_cancelled', 'success', [
            'campaign' => $campaign->id,
        ]);

        return back()->with('success', 'Campaign dibatalkan.');
    }

    // ---------------------------------------------------------------- helpers

    /**
     * @return array{subject: string, body: string, segment: string, schedule_type: string, scheduled_at: ?\Illuminate\Support\Carbon}
     */
    private function validateCampaign(Request $request): array
    {
        $data = $request->validate([
            'subject'       => ['required', 'string', 'max:190'],
            'body'          => ['required', 'string', 'max:20000'],
            'segment'       => ['required', Rule::in(array_keys(Campaign::SEGMENTS))],
            'schedule_type' => ['required', Rule::in([Campaign::SCHEDULE_NOW, Campaign::SCHEDULE_LATER])],
            'scheduled_at'  => ['nullable', 'required_if:schedule_type,scheduled', 'date', 'after:now'],
        ], [], [
            'subject'       => 'subjek email',
            'body'          => 'isi email',
            'segment'       => 'segmen penerima',
            'schedule_type' => 'waktu kirim',
            'scheduled_at'  => 'jadwal kirim',
        ]);

        $data['scheduled_at'] = $data['schedule_type'] === Campaign::SCHEDULE_LATER
            ? \Illuminate\Support\Carbon::parse($data['scheduled_at'])
            : null;

        return $data;
    }

    /** The email snapshot a campaign is sent to (per-segment, no empty addresses). */
    private function segmentUsers(string $segment): \Illuminate\Support\Collection
    {
        $query = match ($segment) {
            Campaign::SEGMENT_USERS => User::query()->where('role', UserRole::User->value),
            Campaign::SEGMENT_ADMINS => User::query()->whereIn('role', [UserRole::Admin->value, UserRole::SuperAdmin->value]),
            default => User::query(),
        };

        return $query->whereNotNull('email')->where('email', '!=', '')->get(['id', 'email']);
    }
}