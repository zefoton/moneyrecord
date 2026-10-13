<?php

namespace App\Jobs;

use App\Models\Campaign;
use App\Models\CampaignRecipient;
use App\Services\MailService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

/**
 * Sends one campaign message to one recipient and links the EmailLog back so
 * a provider "opened" event can later be mapped onto the recipient row.
 */
class SendCampaignEmailJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 60;

    public int $tries = 3;

    public function __construct(
        public string $campaignId,
        public string $recipientId,
        public string $bodyHtml,
    ) {}

    public function handle(MailService $mail): void
    {
        $recipient = CampaignRecipient::query()->where('id', $this->recipientId)
            ->where('campaign_id', $this->campaignId)
            ->firstOrFail();

        $campaign = Campaign::query()->findOrFail($this->campaignId);

        $result = $mail->send(
            $recipient->email,
            $campaign->subject,
            $this->bodyHtml,
            $recipient->user_id,
            'campaign.'.$campaign->id,
        );

        $recipient->email_log_id = $result['log']->id;
        $recipient->status = $result['ok']
            ? CampaignRecipient::STATUS_SENT
            : CampaignRecipient::STATUS_FAILED;
        $recipient->error = $result['ok'] ? null : substr((string) $result['log']->error, 0, 500);
        $recipient->sent_at = now();
        $recipient->save();

        DB::transaction(function () use ($campaign, $result) {
            $campaign->lockForUpdate();

            if ($result['ok']) {
                $campaign->sent_count++;
            } else {
                $campaign->failed_count++;
            }

            $campaign->save();

            if ($campaign->sent_count + $campaign->failed_count >= $campaign->total_recipients) {
                $campaign->status = $campaign->sent_count > 0
                    ? Campaign::STATUS_SENT
                    : Campaign::STATUS_FAILED;
                $campaign->sent_at = $campaign->sent_at ?? now();
                $campaign->save();
            }
        });
    }
}