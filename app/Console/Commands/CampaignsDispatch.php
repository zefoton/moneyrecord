<?php

namespace App\Console\Commands;

use App\Jobs\SendCampaignJob;
use App\Models\Campaign;
use Illuminate\Console\Command;

/**
 * Finds due, not-yet-running campaigns and hands them to the queue.
 *
 * Runs every minute from the scheduler (1.12.9): a campaign scheduled for
 * any point in the future is simply picked up on the first tick at or after
 * its `scheduled_at`.
 */
class CampaignsDispatch extends Command
{
    protected $signature = 'campaigns:dispatch';

    protected $description = 'Kirim campaign yang sudah waktunya ke antrean email.';

    public function handle(): int
    {
        $due = Campaign::query()
            ->where('status', Campaign::STATUS_QUEUED)
            ->where(fn ($q) => $q
                ->whereNull('scheduled_at')
                ->orWhere('scheduled_at', '<=', now()))
            ->get();

        foreach ($due as $campaign) {
            SendCampaignJob::dispatch($campaign->id);
        }

        $this->info($due->count().' campaign masuk antrean.');

        return self::SUCCESS;
    }
}