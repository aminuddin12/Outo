<?php

namespace App\Traits;

use App\Helpers\SlugHelper;
use Illuminate\Database\Eloquent\Builder;

trait HasPublicSlug
{
    public function scopeBySlug(Builder $query, string $slug): Builder
    {
        return $query->where('slug', SlugHelper::normalize($slug));
    }

    public function setSlugAttribute(string $value): void
    {
        $this->attributes['slug'] = SlugHelper::normalize($value);
    }
}
