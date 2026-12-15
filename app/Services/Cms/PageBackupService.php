<?php

namespace App\Services\Cms;

use App\Http\Resources\PublicPageResource;
use App\Models\Cms\PublicPage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PageBackupService
{
    public function __construct(
        private readonly PublicPageManagerService $managerService,
        private readonly CmsTrashService $trashService,
    ) {}

    public function exportBackup(Request $request, ?array $ids = null): array
    {
        $query = PublicPage::withTrashed()
            ->with(['sections', 'tags', 'creator:id,name', 'updater:id,name', 'headerNavigation:id,name', 'footerNavigation:id,name'])
            ->ordered();

        if (is_array($ids) && $ids !== []) {
            $query->whereIn('id', $ids);
        }

        $pages = $query->get();

        return [
            'version' => '1.0',
            'exported_at' => now()->toISOString(),
            'count' => $pages->count(),
            'pages' => PublicPageResource::collection($pages)->resolve($request),
        ];
    }

    public function restoreBackup(array $pagesPayload, ?array $selectedSlugs = null, ?int $actorId = null): array
    {
        return DB::transaction(function () use ($pagesPayload, $selectedSlugs, $actorId): array {
            $restored = [];
            $filterSet = is_array($selectedSlugs) && $selectedSlugs !== []
                ? array_flip($selectedSlugs)
                : null;

            foreach ($pagesPayload as $pageEntry) {
                if (! is_array($pageEntry) || empty($pageEntry['slug'])) {
                    continue;
                }

                $slug = (string) $pageEntry['slug'];

                if ($filterSet !== null && ! isset($filterSet[$slug])) {
                    continue;
                }

                $existing = PublicPage::withTrashed()->where('slug', $slug)->first();

                $translations = $this->normalizeTranslations($pageEntry);
                $status = isset($pageEntry['status']) && in_array($pageEntry['status'], ['published', 'need_review', 'draft'], true)
                    ? (string) $pageEntry['status']
                    : (($pageEntry['is_published'] ?? true) ? 'published' : 'draft');

                $data = [
                    'slug' => $slug,
                    'title' => $pageEntry['title'] ?? $slug,
                    'description' => $pageEntry['description'] ?? null,
                    'meta_title' => $pageEntry['meta_title'] ?? null,
                    'meta_description' => $pageEntry['meta_description'] ?? null,
                    'meta_keywords' => $pageEntry['meta_keywords'] ?? null,
                    'canonical_url' => $pageEntry['canonical_url'] ?? null,
                    'robots' => $pageEntry['robots'] ?? 'index,follow',
                    'og_title' => $pageEntry['og_title'] ?? null,
                    'og_description' => $pageEntry['og_description'] ?? null,
                    'og_image' => $pageEntry['og_image'] ?? null,
                    'structured_data' => $pageEntry['structured_data'] ?? null,
                    'tracking_config' => $pageEntry['tracking_config'] ?? null,
                    'status' => $status,
                    'is_published' => $status === 'published',
                    'is_nav_visible' => (bool) ($pageEntry['is_nav_visible'] ?? true),
                    'sort_order' => (int) ($pageEntry['sort_order'] ?? 0),
                    'header_navigation_id' => $pageEntry['header_navigation_id'] ?? null,
                    'footer_navigation_id' => $pageEntry['footer_navigation_id'] ?? null,
                    'tags' => is_array($pageEntry['tags'] ?? null) ? $pageEntry['tags'] : [],
                    'sections' => is_array($pageEntry['sections'] ?? null) ? $pageEntry['sections'] : [],
                    'translations' => $translations,
                ];

                if ($existing instanceof PublicPage) {
                    if ($existing->trashed()) {
                        $existing = $this->trashService->restorePage($existing, $actorId);
                    }
                    $saved = $this->managerService->updatePage($existing, $data, $actorId);
                } else {
                    $saved = $this->managerService->createPage($data, $actorId);
                }

                $restored[] = $saved->loadCount([]);
            }

            return $restored;
        });
    }

    private function normalizeTranslations(array $pageEntry): array
    {
        $raw = $pageEntry['translations'] ?? [];

        return is_array($raw) ? $raw : [];
    }
}
