<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * A one-off HTML/plain email built from a subject string and a markdown-ish
 * body. Used for both the test send and every campaign recipient — the
 * provider config lives on the transport, not the message.
 */
class GenericMail extends Mailable
{
    public function __construct(
        string $subject,
        public string $bodyHtml,
    ) {
        $this->subject = $subject;
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.generic',
            with: [
                'subject' => $this->subject,
                'body'    => $this->bodyHtml,
            ]
        );
    }
}