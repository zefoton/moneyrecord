<?php

namespace App\Services;

use App\Models\EmailLog;
use Symfony\Component\Mime\Email;

/**
 * Records every outbound email into `email_logs`.
 *
 * The pipeline never trusts the queue: a message that reaches the transport
 * gets `sent`, a throw is `failed` with the error kept for the panel. Bounce
 * and spam statuses are stamped later by the provider webhook.
 */
class EmailLogger
{
    public function log(
        string $recipient,
        ?string $subject = null,
        ?string $template = null,
        ?string $userId = null,
        string $status = EmailLog::STATUS_SENT,
        ?string $provider = null,
        ?string $messageId = null,
        ?\Throwable $error = null,
    ): EmailLog {
        return EmailLog::create([
            'recipient'  => $recipient,
            'subject'    => $subject,
            'template'   => $template,
            'user_id'    => $userId,
            'status'     => $status,
            'provider'   => $provider,
            'message_id' => $messageId,
            'error'      => $error?->getMessage(),
            'sent_at'    => now(),
        ]);
    }

    public function logFromMessage(
        Email $message,
        ?string $template = null,
        ?string $userId = null,
        string $status = EmailLog::STATUS_SENT,
        ?string $provider = null,
        ?\Throwable $error = null,
    ): EmailLog {
        $recipient = array_values($message->getTo())[0]?->getAddress() ?? '?';

        return $this->log(
            $recipient,
            $message->getSubject(),
            $template,
            $userId,
            $status,
            $provider,
            $message->getMessageId(),
            $error,
        );
    }
}