<?php

namespace App\Services;

use App\Models\System\CompanyProfile;
use App\Models\User\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class CompanyProfileService
{
    public function getForUser(User $user): CompanyProfile
    {
        return CompanyProfile::forUser($user)->first() ?? new CompanyProfile([
            'user_id' => $user->id,
            'company_name' => '',
            'timezone' => config('app.timezone', 'UTC'),
            'currency' => 'USD',
        ]);
    }

    public function updateForUser(
        User $user,
        array $validatedData,
        ?UploadedFile $logo = null,
        bool $removeLogo = false,
    ): CompanyProfile {
        $profile = CompanyProfile::forUser($user)->first() ?? new CompanyProfile([
            'user_id' => $user->id,
        ]);

        $attributes = Arr::except($validatedData, ['logo', 'remove_logo']);
        $profile->fill($attributes);

        if ($removeLogo && $profile->logo_path !== null) {
            Storage::disk('public')->delete($profile->logo_path);
            $profile->logo_path = null;
        }

        if ($logo !== null) {
            if ($profile->logo_path !== null) {
                Storage::disk('public')->delete($profile->logo_path);
            }

            $storedPath = $logo->store('company-logos', 'public');

            if ($storedPath === false) {
                throw new RuntimeException('Unable to store company logo.');
            }

            $profile->logo_path = $storedPath;
        }

        $profile->save();

        return $profile->refresh();
    }

    public function options(): array
    {
        return [
            'industries' => [
                ['value' => 'technology', 'label' => 'Technology & Software'],
                ['value' => 'finance', 'label' => 'Finance & Accounting'],
                ['value' => 'healthcare', 'label' => 'Healthcare & Life Sciences'],
                ['value' => 'retail', 'label' => 'Retail & E-commerce'],
                ['value' => 'manufacturing', 'label' => 'Manufacturing & Logistics'],
                ['value' => 'education', 'label' => 'Education & Training'],
                ['value' => 'consulting', 'label' => 'Consulting & Professional Services'],
                ['value' => 'media', 'label' => 'Media & Entertainment'],
                ['value' => 'other', 'label' => 'Other'],
            ],
            'companySizes' => [
                ['value' => '1-10', 'label' => '1-10 employees'],
                ['value' => '11-50', 'label' => '11-50 employees'],
                ['value' => '51-200', 'label' => '51-200 employees'],
                ['value' => '201-500', 'label' => '201-500 employees'],
                ['value' => '501+', 'label' => '501+ employees'],
            ],
            'currencies' => [
                ['value' => 'USD', 'label' => 'USD ($) - US Dollar'],
                ['value' => 'EUR', 'label' => 'EUR (€) - Euro'],
                ['value' => 'GBP', 'label' => 'GBP (£) - British Pound'],
                ['value' => 'IDR', 'label' => 'IDR (Rp) - Indonesian Rupiah'],
                ['value' => 'SGD', 'label' => 'SGD (S$) - Singapore Dollar'],
                ['value' => 'JPY', 'label' => 'JPY (¥) - Japanese Yen'],
                ['value' => 'AUD', 'label' => 'AUD (A$) - Australian Dollar'],
            ],
            'timezones' => [
                ['value' => 'UTC', 'label' => 'UTC (Coordinated Universal Time)'],
                ['value' => 'Asia/Jakarta', 'label' => 'Asia/Jakarta (WIB, UTC+07:00)'],
                ['value' => 'Asia/Makassar', 'label' => 'Asia/Makassar (WITA, UTC+08:00)'],
                ['value' => 'Asia/Jayapura', 'label' => 'Asia/Jayapura (WIT, UTC+09:00)'],
                ['value' => 'Asia/Singapore', 'label' => 'Asia/Singapore (SGT, UTC+08:00)'],
                ['value' => 'Asia/Tokyo', 'label' => 'Asia/Tokyo (JST, UTC+09:00)'],
                ['value' => 'Europe/London', 'label' => 'Europe/London (GMT/BST)'],
                ['value' => 'Europe/Berlin', 'label' => 'Europe/Berlin (CET/CEST)'],
                ['value' => 'America/New_York', 'label' => 'America/New_York (EST/EDT)'],
                ['value' => 'America/Los_Angeles', 'label' => 'America/Los_Angeles (PST/PDT)'],
            ],
        ];
    }
}
