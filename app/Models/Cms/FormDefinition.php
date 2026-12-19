<?php

namespace App\Models\Cms;

use App\Models\User\User;
use App\Traits\LogsDomainActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'name',
    'slug',
    'description',
    'status',
    'consent_wording',
    'consent_version',
    'spam_policy',
    'retention_period',
    'pii_fields',
    'searchable_fields',
    'created_by',
    'updated_by',
    'published_at',
])]
class FormDefinition extends Model
{
    use LogsDomainActivity, SoftDeletes;

    protected $table = 'cms_form_definitions';

    protected function casts(): array
    {
        return [
            'pii_fields' => 'array',
            'searchable_fields' => 'array',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(FormRevision::class)->orderBy('revision_number', 'desc');
    }

    public function publishedRevision(): HasMany
    {
        return $this->hasMany(FormRevision::class)->where('is_published', true);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(FormSubmission::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->where(function (Builder $builder): void {
                $builder
                    ->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            });
    }

    public function scopeDraft(Builder $query): Builder
    {
        return $query->where('status', 'draft');
    }

    public function scopeArchived(Builder $query): Builder
    {
        return $query->where('status', 'archived');
    }
}
