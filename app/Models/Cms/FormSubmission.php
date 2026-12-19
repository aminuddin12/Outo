<?php

namespace App\Models\Cms;

use App\Traits\LogsDomainActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

#[Fillable([
    'form_definition_id',
    'form_revision_id',
    'submission_token',
    'field_data',
    'pii_data',
    'ip_hash',
    'consent_version',
    'consent_given_at',
    'status',
    'submitted_at',
    'purge_at',
    'updated_by',
])]
class FormSubmission extends Model implements HasMedia
{
    use InteractsWithMedia, LogsDomainActivity, SoftDeletes;

    protected $table = 'cms_form_submissions';

    protected function casts(): array
    {
        return [
            'field_data' => 'array',
            'consent_given_at' => 'datetime',
            'submitted_at' => 'datetime',
            'purge_at' => 'datetime',
            'status' => 'string',
            'updated_by' => 'integer',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('submission_files');
    }

    public function definition(): BelongsTo
    {
        return $this->belongsTo(FormDefinition::class, 'form_definition_id');
    }

    public function revision(): BelongsTo
    {
        return $this->belongsTo(FormRevision::class, 'form_revision_id');
    }

    public function getPiiDataAttribute(?string $value): ?array
    {
        if ($value === null) {
            return null;
        }

        $decrypted = decrypt($value);

        return $decrypted === '' ? null : json_decode($decrypted, true);
    }

    public function setPiiDataAttribute(?array $value): void
    {
        if ($value === null) {
            $this->attributes['pii_data'] = null;

            return;
        }

        $this->attributes['pii_data'] = encrypt(json_encode($value));
    }
}
