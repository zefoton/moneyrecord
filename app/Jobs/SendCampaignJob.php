<?php

namespace App\Jobs;

use App\Models\Campaign;
use App\Models\CampaignRecipient;
use App\Services\MailService;
use App\Services\MarkdownSanitizer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

/**
 * Claims a campaign's recipient list and pushes one `SendCampaignEmailJob`
 * per destination. The aggregate counters are bumped as the per-recipient
 * jobs finish.
 */
class SendCampaignJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 120;

    public function __construct(public string $campaignId) {}

    public function handle(MailService $mail, MarkdownSanitizer $markdown): void
    {
        $campaign = Campaign::query()->findOrFail($this->campaignId);

        // Claim the campaign atomically. An immediate storeCampaign dispatches
        // this job AND the minute scheduler may pick the same row (it matches
        // queued campaigns with a null or past scheduled_at); only the first
        // job to flip the status to SENDING goes on.
        $claimed = DB::transaction(function () use ($campaign): bool {
            $locked = Campaign::query()->lockForUpdate()->find($this->campaignId);

            if (! $locked || $locked->status !== Campaign::STATUS_QUEUED) {
                return false;
            }

            $locked->status = Campaign::STATUS_SENDING;
            $locked->save();

            return true;
        });

        if (! $claimed) {
            return;
        }

        $bodyHtml = $markdown->toHtml($campaign->body);

        $campaign->recipients()
            ->where('status', CampaignRecipient::STATUS_PENDING)
            ->chunkById(200, function ($recipients) use ($campaign, $bodyHtml) {
                foreach ($recipients as $recipient) {
                    SendCampaignEmailJob::dispatch($campaign->id, $recipient->id, $bodyHtml);
                }
            });
    }
}