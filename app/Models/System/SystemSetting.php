<?php

declare(strict_types=1);

namespace App\Models\System;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Crypt;

#[Fillable([
    'category_id',
    'key',
    'label',
    'type',
    'group',
    'is_encrypted',
    'env_key',
    'value',
    'options',
    'sort_order',
    'is_system',
])]
class SystemSetting extends Model
{
    use HasFactory;

    protected $table = 'system_settings';

    protected function casts(): array
    {
        return [
            'category_id' => 'integer',
            'is_encrypted' => 'boolean',
            'options' => 'array',
            'sort_order' => 'integer',
            'is_system' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(SettingCategory::class, 'category_id');
    }

    /**
     * Helper resolver nilai: jika ada env_key dan di .env terisi, ambil dari .env.
     * Jika is_encrypted true, dekripsi nilainya saat dibaca.
     */
    public function getEffectiveValueAttribute(): mixed
    {
        if ($this->env_key && env($this->env_key) !== null) {
            return env($this->env_key);
        }

        $raw = $this->value;

        if ($this->is_encrypted && ! empty($raw)) {
            try {
                return Crypt::decryptString($raw);
            } catch (\Throwable $e) {
                return $raw;
            }
        }

        return $raw;
    }
}
