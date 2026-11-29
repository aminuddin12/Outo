<?php

namespace App\Services\Cms;

use App\Events\PublicSettingsUpdated;
use App\Models\Cms\PublicPage;
use App\Settings\PublicCmsSettings;
use App\Settings\SecuritySettings;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class PublicPageManagerService
{
    public function __construct(
        private readonly PublicCmsSettings $publicCmsSettings,
        private readonly SecuritySettings $securitySettings,
    ) {}

    public function createPage(array $validated): PublicPage
    {
        return DB::transaction(function () use ($validated): PublicPage {
            $pageData = Arr::except($validated, ['sections', 'tags']);

            if (($pageData['is_published'] ?? true) && ! isset($pageData['published_at'])) {
                $pageData['published_at'] = now();
            }

            $page = PublicPage::query()->create($pageData);

            if (isset($validated['tags']) && is_array($validated['tags'])) {
                $page->syncTags($validated['tags']);
            }

            if (isset($validated['sections']) && is_array($validated['sections'])) {
                $this->syncSections($page, $validated['sections']);
            }

            return $page->load(['sections', 'tags', 'media']);
        });
    }

    public function updatePage(PublicPage $page, array $validated): PublicPage
    {
        return DB::transaction(function () use ($page, $validated): PublicPage {
            $pageData = Arr::except($validated, ['sections', 'tags']);
            $page->update($pageData);

            if (array_key_exists('tags', $validated) && is_array($validated['tags'])) {
                $page->syncTags($validated['tags']);
            }

            if (array_key_exists('sections', $validated) && is_array($validated['sections'])) {
                $page->sections()->delete();
                $this->syncSections($page, $validated['sections']);
            }

            return $page->refresh()->load(['sections', 'tags', 'media']);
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
