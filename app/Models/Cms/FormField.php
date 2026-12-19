<?php

namespace App\Models\Cms;

use App\Traits\LogsDomainActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'form_revision_id',
    'field_key',
    'field_type',
    'label',
    'validation_rules',
    'is_required',
    'is_pii',
    'is_searchable',
    'sort_order',
    'options',
])]
class FormField extends Model
{
    use LogsDomainActivity;

    protected $table = 'cms_form_fields';

    protected function casts(): array
    {
        return [
            'label' => 'array',
            'validation_rules' => 'array',
            'is_required' => 'boolean',
            'is_pii' => 'boolean',
            'is_searchable' => 'boolean',
            'options' => 'array',
        ];
    }

    public function revision(): BelongsTo
    {
        return $this->belongsTo(FormRevision::class, 'form_revision_id');
    }
}
