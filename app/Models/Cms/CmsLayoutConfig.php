<?php

namespace App\Models\Cms;

use App\Models\User\User;
use App\Traits\LogsDomainActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'module_key',
    'kpi_columns_mobile',
    'kpi_columns_desktop',
    'density',
    'surface_variant',
    'show_tabs',
    'default_view_mode',
    'visible_kpis',
    'visible_columns',
    'public_rhythm',
    'updated_by',
])]
class CmsLayoutConfig extends Model
{
    use LogsDomainActivity;

    protected function casts(): array
    {
        return [
            'kpi_columns_mobile' => 'integer',
            'kpi_columns_desktop' => 'integer',
            'show_tabs' => 'boolean',
            'visible_kpis' => 'array',
            'visible_columns' => 'array',
        ];
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
