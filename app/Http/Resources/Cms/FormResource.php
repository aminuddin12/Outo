<?php

namespace App\Http\Resources\Cms;

use App\Models\Cms\FormDefinition;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

class FormResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $form = $this->resource;
        assert($form instanceof FormDefinition);

        return [
            'id' => $form->getKey(),
            'name' => $form->name,
            'slug' => $form->slug,
            'description' => $form->description,
            'status' => $form->status,
            'consent_wording' => $form->consent_wording,
            'consent_version' => $form->consent_version,
            'spam_policy' => $form->spam_policy,
            'retention_period' => $form->retention_period,
            'pii_fields' => $form->pii_fields,
            'searchable_fields' => $form->searchable_fields,
            'published_at' => $form->published_at ? Carbon::parse($form->published_at)->toISOString() : null,
            'created_at' => $form->created_at?->toISOString(),
            'updated_at' => $form->updated_at?->toISOString(),
            'creator' => $form->creator?->only(['id', 'name', 'email']),
            'updater' => $form->updater?->only(['id', 'name', 'email']),
        ];
    }
}
