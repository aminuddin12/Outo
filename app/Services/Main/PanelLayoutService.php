<?php

namespace App\Services\Main;

use App\Models\User\User;
use App\Models\User\UserPanelLayout;

class PanelLayoutService
{
    public const VALID_SECTIONS = ['pages', 'layouts', 'modules', 'automation', 'components'];

    public function getForUser(User $user, string $section): UserPanelLayout
    {
        $existing = UserPanelLayout::query()
            ->forUser($user)
            ->forSection($section)
            ->first();

        if ($existing instanceof UserPanelLayout) {
            return $existing;
        }

        return new UserPanelLayout([
            'user_id' => $user->id,
            'section_slug' => $section,
            'layout_mode' => 'grid',
            'columns' => 12,
            'density' => 'comfortable',
            'widgets' => $this->defaultWidgetsFor($section),
        ]);
    }

    public function updateForUser(User $user, string $section, array $validated): UserPanelLayout
    {
        $widgets = collect($validated['widgets'])
            ->sortBy('order')
            ->values()
            ->map(function (array $widget, int $index): array {
                $widget['order'] = $index + 1;

                return $widget;
            })
            ->all();

        return UserPanelLayout::query()->updateOrCreate(
            [
                'user_id' => $user->id,
                'section_slug' => $section,
            ],
            [
                'layout_mode' => $validated['layout_mode'] ?? 'grid',
                'columns' => $validated['columns'] ?? 12,
                'density' => $validated['density'] ?? 'comfortable',
                'widgets' => $widgets,
            ],
        );
    }

    public function resetForUser(User $user, string $section): UserPanelLayout
    {
        UserPanelLayout::query()
            ->forUser($user)
            ->forSection($section)
            ->delete();

        return $this->getForUser($user, $section);
    }

    public function defaultWidgetsFor(string $section): array
    {
        return match ($section) {
            'layouts' => [
                ['id' => 'chart', 'type' => 'chart', 'title' => 'Analytics Chart', 'visible' => true, 'order' => 1, 'colSpan' => 6, 'size' => 'normal', 'variant' => 'donut', 'dataSource' => 'section_overview'],
                ['id' => 'kpis', 'type' => 'kpi_cards', 'title' => 'Key Metrics', 'visible' => true, 'order' => 2, 'colSpan' => 6, 'size' => 'normal', 'variant' => 'outlined', 'cardShape' => 'rounded', 'cardGroup' => 'Metrics', 'maxItems' => 3, 'dataSource' => 'section_overview'],
                ['id' => 'table', 'type' => 'table', 'title' => 'Data Table', 'visible' => true, 'order' => 3, 'colSpan' => 12, 'size' => 'normal', 'variant' => 'default', 'dataSource' => 'section_overview'],
                ['id' => 'cards', 'type' => 'feature_cards', 'title' => 'Capability Cards', 'visible' => true, 'order' => 4, 'colSpan' => 12, 'size' => 'normal', 'variant' => 'triple', 'cardShape' => 'rounded', 'cardGroup' => 'Capabilities', 'maxItems' => 6, 'dataSource' => 'section_overview'],
            ],
            'modules' => [
                ['id' => 'kpis', 'type' => 'kpi_cards', 'title' => 'Key Metrics', 'visible' => true, 'order' => 1, 'colSpan' => 12, 'size' => 'normal', 'variant' => 'elevated', 'cardShape' => 'rounded', 'cardGroup' => 'Modules', 'maxItems' => 3, 'dataSource' => 'section_overview'],
                ['id' => 'cards', 'type' => 'feature_cards', 'title' => 'Capability Cards', 'visible' => true, 'order' => 2, 'colSpan' => 5, 'size' => 'normal', 'variant' => 'list', 'cardShape' => 'soft', 'cardGroup' => 'Extensions', 'maxItems' => 6, 'dataSource' => 'section_overview'],
                ['id' => 'chart', 'type' => 'chart', 'title' => 'Analytics Chart', 'visible' => true, 'order' => 3, 'colSpan' => 7, 'size' => 'normal', 'variant' => 'trend', 'dataSource' => 'section_overview'],
                ['id' => 'table', 'type' => 'table', 'title' => 'Data Table', 'visible' => true, 'order' => 4, 'colSpan' => 12, 'size' => 'normal', 'variant' => 'default', 'dataSource' => 'section_overview'],
            ],
            'automation' => [
                ['id' => 'kpis', 'type' => 'kpi_cards', 'title' => 'Key Metrics', 'visible' => true, 'order' => 1, 'colSpan' => 12, 'size' => 'normal', 'variant' => 'muted', 'cardShape' => 'rounded', 'cardGroup' => 'Queue Health', 'maxItems' => 3, 'dataSource' => 'section_overview'],
                ['id' => 'chart', 'type' => 'chart', 'title' => 'Analytics Chart', 'visible' => true, 'order' => 2, 'colSpan' => 12, 'size' => 'compact', 'variant' => 'stacked', 'dataSource' => 'section_overview'],
                ['id' => 'table', 'type' => 'table', 'title' => 'Data Table', 'visible' => true, 'order' => 3, 'colSpan' => 7, 'size' => 'normal', 'variant' => 'default', 'dataSource' => 'section_overview'],
                ['id' => 'cards', 'type' => 'feature_cards', 'title' => 'Capability Cards', 'visible' => true, 'order' => 4, 'colSpan' => 5, 'size' => 'normal', 'variant' => 'list', 'cardShape' => 'square', 'cardGroup' => 'Triggers', 'maxItems' => 6, 'dataSource' => 'section_overview'],
            ],
            'components' => [
                ['id' => 'cards', 'type' => 'feature_cards', 'title' => 'Capability Cards', 'visible' => true, 'order' => 1, 'colSpan' => 12, 'size' => 'normal', 'variant' => 'triple', 'cardShape' => 'rounded', 'cardGroup' => 'UI Registry', 'maxItems' => 6, 'dataSource' => 'section_overview'],
                ['id' => 'chart', 'type' => 'chart', 'title' => 'Analytics Chart', 'visible' => true, 'order' => 2, 'colSpan' => 6, 'size' => 'normal', 'variant' => 'trend', 'dataSource' => 'section_overview'],
                ['id' => 'table', 'type' => 'table', 'title' => 'Data Table', 'visible' => true, 'order' => 3, 'colSpan' => 6, 'size' => 'normal', 'variant' => 'default', 'dataSource' => 'section_overview'],
                ['id' => 'kpis', 'type' => 'kpi_cards', 'title' => 'Key Metrics', 'visible' => true, 'order' => 4, 'colSpan' => 12, 'size' => 'compact', 'variant' => 'accent', 'cardShape' => 'rounded', 'cardGroup' => 'Tokens', 'maxItems' => 3, 'dataSource' => 'section_overview'],
            ],
            default => [
                ['id' => 'kpis', 'type' => 'kpi_cards', 'title' => 'Key Metrics', 'visible' => true, 'order' => 1, 'colSpan' => 12, 'size' => 'normal', 'variant' => 'elevated', 'cardShape' => 'rounded', 'cardGroup' => 'Overview', 'maxItems' => 3, 'dataSource' => 'section_overview'],
                ['id' => 'table', 'type' => 'table', 'title' => 'Data Table', 'visible' => true, 'order' => 2, 'colSpan' => 7, 'size' => 'normal', 'variant' => 'default', 'dataSource' => 'section_overview'],
                ['id' => 'chart', 'type' => 'chart', 'title' => 'Analytics Chart', 'visible' => true, 'order' => 3, 'colSpan' => 5, 'size' => 'normal', 'variant' => 'bar', 'dataSource' => 'section_overview'],
                ['id' => 'cards', 'type' => 'feature_cards', 'title' => 'Capability Cards', 'visible' => true, 'order' => 4, 'colSpan' => 12, 'size' => 'normal', 'variant' => 'split', 'cardShape' => 'rounded', 'cardGroup' => 'Features', 'maxItems' => 6, 'dataSource' => 'section_overview'],
            ],
        };
    }
}
