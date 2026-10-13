<?php

namespace App\Console\Commands;

use App\Services\SecurityLogger;
use Illuminate\Console\Command;

/**
 * Daily retention cleanup for security + audit logs (Modul 7.4).
 *
 * Wired to the scheduler; the panel exposes the retention day counts.
 */
class CleanupLogs extends Command
{
    protected $signature = 'log:purge';

    protected $description = 'Bersihkan security + audit log di atas batas retensi.';

    public function handle(SecurityLogger $logger): int
    {
        $purged = $logger->purge();

        $this->info("Purged {$purged} log row(s) past retention.");

        return self::SUCCESS;
    }
}