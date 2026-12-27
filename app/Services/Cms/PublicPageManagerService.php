<?php

namespace App\Services\Cms;

use App\Events\PublicPagePublishStateChanged;
use App\Events\PublicSettingsUpdated;
use App\Models\Cms\PublicPage;
use App\Settings\PublicCmsSettings;
use App\Settings\SecuritySettings;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PublicPageManagerService
{
    public function __construct(
        private readonly PublicCmsSettings $publicCmsSettings,
        private readonly SecuritySettings $securitySettings,
        private readonly PublicRenderResolver $renderResolver,
    ) {}

    public function createPage(array $validated, ?int $actorId = null): PublicPage
    {
        return DB::transaction(function () use ($validated, $actorId): PublicPage {
            $authenticatedUserId = Auth::id();
            $resolvedActorId = $actorId ?? ($authenticatedUserId === null ? null : (int) $authenticatedUserId);
            $pageData = Arr::except($validated, ['sections', 'tags', 'translations']);
            $pageData = $this->normalizeStatusAndPublishState($pageData, true);

            if ($resolvedActorId !== null) {
                $pageData['created_by'] = $resolvedActorId;
                $pageData['updated_by'] = $resolvedActorId;
            }

            if (($pageData['is_published'] ?? true) && ! isset($pageData['published_at'])) {
                $pageData['published_at'] = now();
            }

            $page = PublicPage::query()->create($pageData);

            if (isset($validated['translations']) && is_array($validated['translations'])) {
                $this->applyTranslations($page, $validated['translations']);
                $page->save();
            }

            if (isset($validated['tags']) && is_array($validated['tags'])) {
                $page->syncTags($validated['tags']);
            }

            if (isset($validated['sections']) && is_array($validated['sections'])) {
                $this->syncSections($page, $validated['sections']);
            }

            if ($page->is_published) {
                PublicPagePublishStateChanged::dispatch([(int) $page->getKey()], true, $resolvedActorId);
            } else {
                DB::afterCommit(fn () => $this->renderResolver->invalidateAll());
            }

            return $page->load(['sections', 'tags', 'media', 'creator:id,name', 'updater:id,name', 'headerNavigation:id,name', 'footerNavigation:id,name']);
        });
    }

    public function updatePage(PublicPage $page, array $validated, ?int $actorId = null): PublicPage
    {
        return DB::transaction(function () use ($page, $validated, $actorId): PublicPage {
            $authenticatedUserId = Auth::id();
            $resolvedActorId = $actorId ?? ($authenticatedUserId === null ? null : (int) $authenticatedUserId);
            $wasPublished = (bool) $page->is_published;
            $pageData = Arr::except($validated, ['sections', 'tags', 'translations']);
            $pageData = $this->normalizeStatusAndPublishState($pageData, false, $page);

            if ($resolvedActorId !== null) {
                $pageData['updated_by'] = $resolvedActorId;
            }

            $page->update($pageData);
            $isPublishedNow = (bool) $page->is_published;

            if (isset($validated['translations']) && is_array($validated['translations'])) {
                $this->applyTranslations($page, $validated['translations']);
                $page->save();
            }

            if (array_key_exists('tags', $validated) && is_array($validated['tags'])) {
                $page->syncTags($validated['tags']);
            }

            if (array_key_exists('sections', $validated) && is_array($validated['sections'])) {
                $page->sections()->delete();
                $this->syncSections($page, $validated['sections']);
            }

            if ($wasPublished !== $isPublishedNow) {
                PublicPagePublishStateChanged::dispatch([(int) $page->getKey()], $isPublishedNow, $resolvedActorId);
            } else {
                DB::afterCommit(fn () => $this->renderResolver->invalidateAll());
            }

            return $page->refresh()->load(['sections', 'tags', 'media', 'creator:id,name', 'updater:id,name', 'headerNavigation:id,name', 'footerNavigation:id,name']);
        });
    }

    public function updatePublicSettings(array $validated, ?int $userId): PublicCmsSettings
    {
        $this->publicCmsSettings->fill($validated);
        $this->publicCmsSettings->save();

        PublicSettingsUpdated::dispatch('public_cms', $userId, $validated);

        return $this->publicCmsSettings;
    }

    public function updateSecuritySettings(array $validated, ?int $userId): SecuritySettings
    {
        $this->securitySettings->fill($validated);
        $this->securitySettings->save();

        PublicSettingsUpdated::dispatch('security', $userId, $validated);

        return $this->securitySettings;
    }

    private function normalizeStatusAndPublishState(array $pageData, bool $isCreate, ?PublicPage $existing = null): array
    {
        if (isset($pageData['status']) && is_string($pageData['status'])) {
            $pageData['is_published'] = $pageData['status'] === 'published';
            if ($pageData['is_published'] && ($existing?->published_at === null)) {
                $pageData['published_at'] = $pageData['published_at'] ?? now();
            }

            return $pageData;
        }

        if (array_key_exists('is_published', $pageData)) {
            $pageData['status'] = $pageData['is_published'] ? 'published' : 'draft';
        } elseif ($isCreate) {
            $pageData['is_published'] = $pageData['is_published'] ?? true;
            $pageData['status'] = $pageData['is_published'] ? 'published' : 'draft';
        }

        return $pageData;
    }

    private function applyTranslations(PublicPage $page, array $translations): void
    {
        foreach ($translations as $attribute => $localeMap) {
            if (! in_array($attribute, $page->translatable, true) || ! is_array($localeMap)) {
                continue;
            }

            foreach ($localeMap as $locale => $value) {
                if (! is_string($locale) || $locale === '') {
                    continue;
                }

                if ($value === null || $value === '') {
                    $page->forgetTranslation($attribute, $locale);
                } elseif (is_string($value)) {
                    $page->setTranslation($attribute, $locale, $value);
                }
            }
        }
    }

    private function syncSections(PublicPage $page, array $sections): void
    {
        foreach ($sections as $index => $section) {
            $page->sections()->create([
                'section_key' => $section['section_key'],
                'type' => $section['type'],
                'payload' => $section['payload'],
                'translations' => $section['translations'] ?? null,
                'sort_order' => $section['sort_order'] ?? ($index + 1),
                'is_active' => $section['is_active'] ?? true,
            ]);
        }
    }
}
