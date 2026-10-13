<?php

namespace App\Services;

use App\Mail\GenericMail;
use App\Models\EmailLog;
use App\Models\User;
use App\Support\MailConfig;
use Illuminate\Mail\MailManager;

/**
 * Sends outbound mail through the DB-configured SMTP transport and records
 * every attempt (success or failure) in `email_logs` via EmailLogger.
 *
 * The transport is rebuilt on every call: provider credentials live in
 * settings and change from the panel, so a long-lived mailer would send
 * through yesterday's password.
 */
class MailService
{
    public function __construct(
        private readonly EmailLogger $logger,
    ) {}

    /**
     * Alias used by tests and callers that don't care about the transport.
     */
    public function config(): array
    {
        return MailConfig::config();
    }

    public function sendToUser(
        User $user,
        string $subject,
        string $bodyHtml,
        ?string $template = null,
    ): array {
        return $this->send($user->email, $subject, $bodyHtml, $user->id, $template);
    }

    /**
     * Send one message. Never throws for the caller: a transport failure is
     * captured, logged as `failed` and returned for the panel to display.
     *
     * @return array{ok: bool, log: EmailLog}
     */
    public function send(
        string $recipient,
        string $subject,
        string $bodyHtml,
        ?string $userId = null,
        ?string $template = null,
    ): array {
        if (! MailConfig::isConfigured()) {
            $log = $this->logger->log(
                $recipient,
                $subject,
                $template,
                $userId,
                EmailLog::STATUS_FAILED,
                null,
                null,
                new \RuntimeException('Transport email belum dikonfigurasi.'),
            );

            return ['ok' => false, 'log' => $log];
        }

        $config = MailConfig::config();

        try {
            $mailer = app(MailManager::class)->buildMailer(MailConfig::transportConfig());

            $message = new GenericMail($subject, $bodyHtml);

            $message->from($config['from_address'], $config['from_name']);
            $message->to($recipient);

            $mailer->send($message);

            $log = $this->logger->log(
                $recipient,
                $subject,
                $template,
                $userId,
                EmailLog::STATUS_SENT,
                $config['provider'] === 'smtp' ? 'smtp' : $config['provider'],
                null,
                null,
            );

            return ['ok' => true, 'log' => $log];
        } catch (\Throwable $e) {
            $log = $this->logger->log(
                $recipient,
                $subject,
                $template,
                $userId,
                EmailLog::STATUS_FAILED,
                $config['provider'] === 'smtp' ? 'smtp' : $config['provider'],
                null,
                $e,
            );

            return ['ok' => false, 'log' => $log];
        }
    }
}