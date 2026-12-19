<?php

namespace App\Jobs\Cms;

use App\Mail\FormSubmissionReceived;
use App\Models\Cms\FormSubmission;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Mail;

class SendFormSubmissionNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public readonly int $submissionId,
    ) {}

    public function handle(): void
    {
        $submission = FormSubmission::query()->find($this->submissionId);
        if ($submission === null) {
            return;
        }

        $definition = $submission->definition;
        if ($definition === null) {
            return;
        }

        $recipient = (string) Config::get('cms.form_submission_notification_email', config('mail.from.address'));
        if ($recipient === '') {
            return;
        }

        Mail::to($recipient)->send(new FormSubmissionReceived(
            formName: $definition->name,
            formSlug: $definition->slug,
            submissionToken: $submission->submission_token,
            submittedAt: $submission->submitted_at?->toISOString() ?? '-',
            fieldDataKeys: array_keys($submission->field_data ?? []),
            hasPii: $submission->pii_data !== null && count($submission->pii_data) > 0,
        ));
    }
}
