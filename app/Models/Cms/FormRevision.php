<?php

namespace App\Models\Cms;

use App\Models\User\User;
use App\Traits\LogsDomainActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'form_definition_id',
    'revision_number',
    'schema',
    'consent_wording',
    'consent_version',
    'is_published',
    'published_at',
    'created_by',
])]
class FormRevision extends Model
{
    use LogsDomainActivity;

    protected $table = 'cms_form_revisions';

    protected function casts(): array
    {
        return [
            'schema' => 'array',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function definition(): BelongsTo
    {
        return $this->belongsTo(FormDefinition::class, 'form_definition_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function fields(): HasMany
    {
        return $this->hasMany(FormField::class, 'form_revision_id')->orderBy('sort_order')->orderBy('id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(FormSubmission::class, 'form_revision_id');
    }
}
