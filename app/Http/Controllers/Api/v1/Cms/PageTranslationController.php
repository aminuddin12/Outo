<?php

namespace App\Http\Controllers\Api\v1\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\v1\Cms\UpdatePageTranslationRequest;
use App\Http\Resources\PublicPageResource;
use App\Models\Cms\PublicPage;
use App\Models\Cms\PublicSection;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;

class PageTranslationController extends Controller
{
    public function update(
        UpdatePageTranslationRequest $request,
        PublicPage $publicPage,
        string $locale,
    ): JsonResponse {
        $validated = $request->validated();
        $pageFields = Arr::except($validated, ['sections']);

        foreach ($pageFields as $attribute => $value) {
            $publicPage->setTranslation($attribute, $locale, $value);
        }

        $publicPage->save();

        if (isset($validated['sections']) && is_array($validated['sections'])) {
            foreach ($validated['sections'] as $sectionKey => $sectionPayload) {
                $section = $publicPage->sections()->where('section_key', (string) $sectionKey)->first();

                if ($section instanceof PublicSection) {
                    $translations = is_array($section->translations) ? $section->translations : [];
                    $translations[$locale] = $sectionPayload;
                    $section->update(['translations' => $translations]);
                }
            }
        }

        return PublicPageResource::make($publicPage->refresh()->load(['sections', 'tags', 'media']))
            ->response();
    }
}
