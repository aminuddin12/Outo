<?php

namespace App\Services\Cms;

use App\Jobs\Cms\SendFormSubmissionNotification;
use App\Models\Cms\FormDefinition;
use App\Models\Cms\FormRevision;
use App\Models\Cms\FormSubmission;
use Carbon\CarbonInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class FormSubmissionService
{
    public const MAX_SUBMISSION_AGE_MONTHS = 12;

    public const IP_REDACTION_DAYS = 30;

    public const ALLOWED_STATUSES = ['draft', 'submitted', 'approved', 'rejected'];

    public function createSubmission(
        FormDefinition $definition,
        FormRevision $revision,
        array $fieldData,
        ?array $piiData,
        string $submissionToken,
        ?string $ipHash,
        ?string $consentVersion,
        ?CarbonInterface $consentGivenAt,
        string $status = 'submitted',
        array $mediaFiles = []
    ): FormSubmission {
        if (! in_array($status, self::ALLOWED_STATUSES, true)) {
            $status = 'submitted';
        }

        return DB::transaction(function () use (
            $definition,
            $revision,
            $fieldData,
            $piiData,
            $submissionToken,
            $ipHash,
            $consentVersion,
            $consentGivenAt,
            $status,
            $mediaFiles
        ): FormSubmission {
            $purgeAt = $this->calculatePurgeAt($definition);

            $submission = FormSubmission::query()->create([
                'form_definition_id' => $definition->getKey(),
                'form_revision_id' => $revision->getKey(),
                'submission_token' => $submissionToken,
                'field_data' => $fieldData,
                'pii_data' => $piiData,
                'ip_hash' => $ipHash,
                'consent_version' => $consentVersion,
                'consent_given_at' => $consentGivenAt,
                'status' => $status,
                'submitted_at' => Carbon::now('UTC'),
                'purge_at' => $purgeAt,
            ]);

            foreach ($mediaFiles as $mediaFile) {
                if ($mediaFile instanceof UploadedFile) {
                    $submission->addMedia($mediaFile)->toMediaCollection('submission_files');
                }
            }

            activity()
                ->performedOn($submission)
                ->withProperties([
                    'form_definition_id' => $definition->getKey(),
                    'submission_token' => $submissionToken,
                    'has_pii' => $piiData !== null && count($piiData) > 0,
                    'media_count' => count($mediaFiles),
                    'status' => $status,
                ])
                ->log('form_submission.created');

            SendFormSubmissionNotification::dispatch($submission->getKey());

            return $submission->refresh();
        });
    }

    public function findByToken(string $token): ?FormSubmission
    {
        return FormSubmission::query()->where('submission_token', $token)->first();
    }

    public function redactIp(FormSubmission $submission): void
    {
        $submission->update(['ip_hash' => null]);

        activity()
            ->performedOn($submission)
            ->log('form_submission.ip_redacted');
    }

    public function updateStatus(FormSubmission $submission, string $status, ?string $actorId = null): FormSubmission
    {
        if (! in_array($status, self::ALLOWED_STATUSES, true)) {
            throw new \InvalidArgumentException("Invalid status: {$status}");
        }

        $submission->update([
            'status' => $status,
        ]);

        if ($actorId !== null) {
            $submission->setAttribute('updated_by', $actorId);
            $submission->save();
        }

        activity()
            ->performedOn($submission)
            ->withProperties(['status' => $status])
            ->log('form_submission.status_updated');

        return $submission->refresh();
    }

    public function purgeExpired(): int
    {
        $expired = FormSubmission::query()
            ->whereNotNull('purge_at')
            ->where('purge_at', '<=', Carbon::now('UTC'))
            ->whereNull('deleted_at')
            ->get();

        $count = $expired->count();

        foreach ($expired as $submission) {
            $submission->delete();
        }

        return $count;
    }

    private function calculatePurgeAt(FormDefinition $definition): Carbon
    {
        $period = $definition->retention_period ?? '1_year';

        return match ($period) {
            '30_days' => Carbon::now('UTC')->addDays(30),
            '2_months' => Carbon::now('UTC')->addMonths(2),
            '6_months' => Carbon::now('UTC')->addMonths(6),
            '1_year' => Carbon::now('UTC')->addYear(),
            default => Carbon::now('UTC')->addYear(),
        };
    }
}
