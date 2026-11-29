<?php

namespace App\Models\System;

use App\Models\User\User;
use App\Traits\LogsDomainActivity;
use Database\Factories\CompanyProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

#[Fillable([
    'user_id',
    'company_name',
    'legal_name',
    'industry',
    'company_size',
    'registration_number',
    'tax_id',
    'email',
    'phone',
    'website',
    'address',
    'city',
    'state',
    'postal_code',
    'country',
    'timezone',
    'currency',
    'description',
    'logo_path',
])]
class CompanyProfile extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia, LogsDomainActivity;

    protected static function newFactory(): CompanyProfileFactory
    {
        return CompanyProfileFactory::new();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('logo')->singleFile();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeForUser(Builder $query, User $user): Builder
    {
        return $query->where('user_id', $user->id);
    }
}
