<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class FormSubmissionReceived extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $formName,
        public readonly string $formSlug,
        public readonly string $submissionToken,
        public readonly string $submittedAt,
        public readonly array $fieldDataKeys,
        public readonly bool $hasPii,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: sprintf('[Form Submission] %s — %s', $this->formName, $this->submissionToken),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.form-submission-received',
        );
    }
}
