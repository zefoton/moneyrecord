<?php

namespace App\Console\Commands;

use App\Models\Debt;
use App\Models\TelegramSetting;
use App\Services\TelegramClient;
use App\Support\Money;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Sends due-date and overdue reminders over Telegram.
 *
 * Runs daily from the scheduler. Each (debt, notice) pair is flagged with
 * `reminder_sent` so a reminder is never delivered twice.
 */
class SendDebtReminders extends Command
{
    protected $signature = 'moneyrecord:remind-debts';

    protected $description = 'Kirim pengingat jatuh tempo hutang piutang lewat Telegram';

    public function handle(TelegramClient $telegram): int
    {
        $sent = 0;
        $skipped = 0;

        $debts = Debt::query()
            ->outstanding()
            ->whereNotNull('due_date')
            ->where('reminder_sent', false)
            ->with(['asset', 'user.telegramSetting'])
            ->get();

        foreach ($debts as $debt) {
            $setting = $debt->user?->telegramSetting;

            if (! $setting instanceof TelegramSetting || ! $setting->isReady()) {
                $skipped++;

                continue;
            }

            $days = (int) now()->startOfDay()->diffInDays($debt->due_date->startOfDay(), false);

            $message = match (true) {
                $days > 0 && $setting->alert_due_date && $days <= $setting->reminder_days_before
                    => $this->upcomingText($debt, $days),
                $days === 0 && $setting->alert_due_date => $this->todayText($debt),
                $days < 0 && $setting->alert_overdue => $this->overdueText($debt, abs($days)),
                default => null,
            };

            if ($message === null) {
                $skipped++;

                continue;
            }

            if ($telegram->notify($setting, $message)) {
                $debt->update(['reminder_sent' => true]);
                $sent++;
            } else {
                $skipped++;
            }
        }

        Log::info('Pengingat hutang piutang diproses.', ['terkirim' => $sent, 'dilewati' => $skipped]);

        $this->info("Pengingat dikirim: {$sent}, dilewati: {$skipped}");

        return self::SUCCESS;
    }

    private function upcomingText(Debt $debt, int $days): string
    {
        return $this->header($debt)
            ." Jatuh tempo dalam *{$days} hari* ("
            .$debt->due_date->translatedFormat('d M Y').").\n\n"
            .'Sisa yang harus dibayar: *'.Money::rupiah($debt->remaining()).'*';
    }

    private function todayText(Debt $debt): string
    {
        return $this->header($debt)
            ." Jatuh tempo *HARI INI* (".$debt->due_date->translatedFormat('d M Y').").\n\n"
            .'Sisa yang harus dibayar: *'.Money::rupiah($debt->remaining()).'*';
    }

    private function overdueText(Debt $debt, int $days): string
    {
        return $this->header($debt)
            ." Sudah lewat *{$days} hari* dari jatuh tempo ("
            .$debt->due_date->translatedFormat('d M Y').").\n\n"
            .'Sisa yang harus dibayar: *'.Money::rupiah($debt->remaining()).'*';
    }

    private function header(Debt $debt): string
    {
        $label = $debt->type === Debt::TYPE_PIUTANG ? 'Piutang' : 'Hutang';

        return "📌 *{$label}: {$debt->name}*";
    }
}
