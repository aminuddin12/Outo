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
            'short_display_name' => $profile->short_display_name ?? '',
            'legal_name' => $profile->legal_name ?? '',
            'tagline' => $profile->tagline ?? '',
            'founded_year' => $profile->founded_year,
            'website' => $profile->website ?? '',
            'industry' => $profile->industry ?? '',
            'company_size' => $profile->company_size ?? '',
            'registration_number' => $profile->registration_number ?? '',
            'tax_id' => $profile->tax_id ?? '',
            'tax_status_pkp' => $profile->tax_status_pkp ?? '',
            'tax_pkp_date' => $profile->tax_pkp_date?->toISOString(),
            'legal_entity_type' => $profile->legal_entity_type ?? '',
            'deed_number' => $profile->deed_number ?? '',
            'deed_date' => $profile->deed_date?->toISOString(),
            'authorized_representative' => $profile->authorized_representative ?? '',
            'representative_title' => $profile->representative_title ?? '',
            'legal_address' => $profile->legal_address ?? '',
            'legal_address_same_as_office' => (bool) $profile->legal_address_same_as_office,
            'license_code' => $profile->license_code ?? '',
            'license_expiry' => $profile->license_expiry?->toISOString(),
            'privacy_policy_page_id' => $profile->privacy_policy_page_id ?? '',
            'terms_page_id' => $profile->terms_page_id ?? '',
            'cookie_policy_page_id' => $profile->cookie_policy_page_id ?? '',
            'primary_subdomain' => $profile->primary_subdomain ?? '',
            'custom_domain' => $profile->custom_domain ?? '',
            'force_https' => (bool) $profile->force_https,
            'www_redirect' => $profile->www_redirect ?? 'none',
            'canonical_base_url' => $profile->canonical_base_url ?? '',
            'alias_redirects_301' => $profile->alias_redirects_301 ?? [],
            'subdomain_access_status' => $profile->subdomain_access_status ?? 'active',
            'short_summary' => $profile->short_summary ?? '',
            'organization_type_schemaorg' => $profile->organization_type_schemaorg ?? '',
            'status' => $profile->status ?? 'active',
            'email' => $profile->email ?? '',
            'phone' => $profile->phone ?? '',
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
            'legal_documents' => $profile->legalDocuments?->map(fn ($document): array => [
                'id' => $document->id,
                'document_type' => $document->document_type,
                'file_name' => $document->file_name,
                'mime_type' => $document->mime_type,
                'size' => $document->size,
                'valid_until' => $document->valid_until?->toISOString(),
                'verification_status' => $document->verification_status,
                'uploaded_at' => $document->uploaded_at?->toISOString(),
            ])?->values()?->all() ?? [],
            'domain_dns_records' => $profile->domainDnsRecords?->map(fn ($record): array => [
                'id' => $record->id,
                'record_type' => $record->record_type,
                'host' => $record->host,
                'value' => $record->value,
                'status' => $record->status,
                'last_verified_at' => $record->last_verified_at?->toISOString(),
            ])?->values()?->all() ?? [],
            'updated_at' => $profile->updated_at?->toISOString(),
        ];
    }
}
