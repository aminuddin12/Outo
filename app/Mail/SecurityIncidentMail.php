<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SecurityIncidentMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $ipAddress,
        public readonly string $reason,
        public readonly string $path,
        public readonly int $riskScore,
        public readonly bool $autoBanned,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: sprintf('[Security Alert] %s from %s', $this->reason, $this->ipAddress),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.security-incident',
        );
    }
}
