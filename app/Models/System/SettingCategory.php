<?php

declare(strict_types=1);

namespace App\Models\System;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'title',
    'machine_name',
    'icon',
    'sort_order',
    'is_system',
    'data',
])]
class SettingCategory extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_system' => 'boolean',
            'data' => 'array',
        ];
    }

    public function settings(): HasMany
    {
        return $this->hasMany(SystemSetting::class, 'category_id')->orderBy('sort_order');
    }
}
