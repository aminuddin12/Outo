<?php

namespace App\Services;

use App\Http\Resources\NavigationItemResource;
use App\Models\System\NavigationItem;
use App\Models\User\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;

class NavigationService
{
    public function forRequest(Request $request): ?array
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return null;
        }

        if (! Schema::hasTable('navigation_items')) {
            return [
                'main' => [],
                'footer' => [],
                'subNavigation' => null,
            ];
        }

        $items = NavigationItem::query()
            ->active()
            ->ordered()
            ->get()
            ->filter(fn (NavigationItem $item): bool => $this->isAuthorized($user, $item));

        return [
            'main' => $this->groupItems($items->where('section', 'main'), $request),
            'footer' => $this->mapItems($items->where('section', 'footer')->whereNull('parent_id'), $request, $items),
            'subNavigation' => $this->resolveSubNavigation($items, $request),
        ];
    }

    private function isAuthorized(User $user, NavigationItem $item): bool
    {
        if ($item->permission === null || $item->permission === '') {
            return true;
        }

        return Gate::forUser($user)->allows($item->permission);
    }

    private function groupItems(Collection $items, Request $request): array
    {
        $topLevel = $items->whereNull('parent_id');

        return $topLevel
            ->groupBy('group_key')
            ->filter(fn (Collection $groupItems): bool => $groupItems->isNotEmpty())
            ->map(function (Collection $groupItems) use ($request, $items): array {
                $first = $groupItems->first();
                assert($first instanceof NavigationItem);

                return [
                    'label' => $first->group_label,
                    'badge' => $first->group_badge,
                    'items' => $this->mapItems($groupItems, $request, $items),
                ];
            })
            ->values()
            ->all();
    }

    private function resolveSubNavigation(Collection $items, Request $request): ?array
    {
        $currentPath = trim($request->path(), '/');

        $sectionItems = $items
            ->filter(function (NavigationItem $item) use ($currentPath): bool {
                if ($item->route_prefix === null || $item->route_prefix === '' || $item->parent_id !== null) {
                    return false;
                }

                $prefix = trim($item->route_prefix, '/');

                return $currentPath === $prefix || str_starts_with($currentPath, $prefix.'/');
            })
            ->values();

        if ($sectionItems->isEmpty()) {
            return null;
        }

        $first = $sectionItems->first();
        assert($first instanceof NavigationItem);

        $title = $first->section_title ?: $first->group_label;

        return [
            'title' => $title,
            'description' => $first->section_description ?? '',
            'ariaLabel' => $title,
            'items' => $this->mapItems($sectionItems, $request, $items),
        ];
    }

    private function mapItems(Collection $items, Request $request, Collection $allAuthorizedItems): array
    {
        return $items
            ->values()
            ->map(function (NavigationItem $item) use ($request, $allAuthorizedItems): array {
                $children = $allAuthorizedItems
                    ->where('parent_id', $item->id)
                    ->sortBy(['sort_order', 'id'])
                    ->values();

                $item->setRelation('children', $children);

                return NavigationItemResource::make($item)->resolve($request);
            })
            ->all();
    }
}
