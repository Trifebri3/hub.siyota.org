<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class HubNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $emailSubject,
        public string $badgeLabel,
        public string $bodyHtml,
        public ?string $recipientName = null,
        public ?string $ctaLabel = null,
        public ?string $ctaUrl = null,
        public ?string $replyToEmail = null,
        public ?string $senderName = null,
    ) {}

    public function envelope(): Envelope
    {
        $fromAddress = (string) config('mail.from.address', 'noreply@siyota.or.id');
        $fromName = $this->senderName ?: (string) config('mail.from.name', 'YOTA HUB');

        return new Envelope(
            from: new Address($fromAddress, $fromName),
            replyTo: $this->replyToEmail ? [new Address($this->replyToEmail)] : [],
            subject: $this->emailSubject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.hub-notification',
        );
    }
}
