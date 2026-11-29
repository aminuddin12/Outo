<?php

namespace App\Http\Resources;

use App\Models\System\CompanyProfile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class CompanyProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $profile = $this->resource;
        assert($profile instanceof CompanyProfile);

        return [
            'is_configured' => $profile->exists,
            'company_name' => $profile->company_name ?? '',
            'legal_name' => $profile->legal_name ?? '',
            'industry' => $profile->industry ?? '',
            'company_size' => $profile->company_size ?? '',
            'registration_number' => $profile->registration_number ?? '',
            'tax_id' => $profile->tax_id ?? '',
            'email' => $profile->email ?? '',
            'phone' => $profile->phone ?? '',
            'website' => $profile->website ?? '',
            'address' => $profile->address ?? '',
            'city' => $profile->city ?? '',
            'state' => $profile->state ?? '',
            'postal_code' => $profile->postal_code ?? '',
            'country' => $profile->country ?? '',
            'timezone' => $profile->timezone ?? config('app.timezone', 'UTC'),
            'currency' => $profile->currency ?? 'USD',
            'description' => $profile->description ?? '',
            'logo_url' => $profile->logo_path !== null
                ? Storage::disk('public')->url($profile->logo_path)
                : null,
            'updated_at' => $profile->updated_at?->toISOString(),
        ];
    }
}
