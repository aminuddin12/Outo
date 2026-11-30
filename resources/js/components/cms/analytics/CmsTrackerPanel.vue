<script setup lang="ts">
import {
    ArrowRightLeft,
    Clock,
    MousePointerClick,
    MoveVertical,
    Search,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { useI18n } from '@/composables/useI18n';
import analyticsConfig from '@/configs/cms/analytics.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type { CmsPageTrackerData } from '@/types';

type EventFilterType = 'all' | 'scroll' | 'click' | 'search' | 'navigation';

type Props = {
    tracker?: CmsPageTrackerData;
};

const props = withDefaults(defineProps<Props>(), {
    tracker: () => ({
        summary: {
            scroll: 0,
            click: 0,
            search: 0,
            navigation: 0,
            avg_scroll_depth: 0,
            avg_duration_ms: 0,
        },
        topClicks: [],
        topSearches: [],
        topTransitions: [],
        events: [],
    }),
});

const { t } = useI18n();
const styles = computed(() => resolveSlotClasses(analyticsConfig));
const activeFilter = ref<EventFilterType>('all');

const filterOptions: { value: EventFilterType; label: string }[] = [
    { value: 'all', label: 'All' },
    { value: 'scroll', label: 'Scroll' },
    { value: 'click', label: 'Click' },
    { value: 'search', label: 'Search' },
    { value: 'navigation', label: 'Navigation' },
];

const filteredEvents = computed(() => {
    const all = props.tracker.events ?? [];
    if (activeFilter.value === 'all') {
        return all;
    }

    return all.filter((item) => item.event_type === activeFilter.value);
});
</script>

<template>
    <div :class="styles.panel">
        <div :class="styles.headerBar">
            <div :class="styles.headerInfo">
                <div :class="styles.headerTitle">
                    {{ t('User Behavior & Performance Tracker') }}
                </div>
                <div :class="styles.headerDesc">
                    {{
                        t(
                            'Real-time stream of visitor scrolling depth, clicks, search terms, and page transitions.',
                        )
                    }}
                </div>
            </div>

            <div :class="styles.switcherGroup">
                <button
                    v-for="opt in filterOptions"
                    :key="opt.value"
                    type="button"
                    :class="
                        activeFilter === opt.value
                            ? styles.switchBtnActive
                            : styles.switchBtnIdle
                    "
                    @click="activeFilter = opt.value"
                >
                    {{ t(opt.label) }}
                </button>
            </div>
        </div>

        <div :class="styles.gridFour">
            <div :class="styles.metricCard">
                <div :class="styles.metricHeader">
                    <span :class="styles.metricLabel">
                        {{ t('Scroll Events') }}
                    </span>
                    <MoveVertical :class="styles.metricIcon" />
                </div>
                <div :class="styles.metricValue">
                    {{ props.tracker.summary.scroll }}
                </div>
                <div :class="styles.metricSub">
                    {{ t('Avg Depth') }}:
                    {{ props.tracker.summary.avg_scroll_depth }}%
                </div>
            </div>

            <div :class="styles.metricCard">
                <div :class="styles.metricHeader">
                    <span :class="styles.metricLabel">
                        {{ t('Click Events') }}
                    </span>
                    <MousePointerClick :class="styles.metricIcon" />
                </div>
                <div :class="styles.metricValue">
                    {{ props.tracker.summary.click }}
                </div>
                <div :class="styles.metricSub">
                    {{ t('Tracked CTA & link clicks') }}
                </div>
            </div>

            <div :class="styles.metricCard">
                <div :class="styles.metricHeader">
                    <span :class="styles.metricLabel">
                        {{ t('Search & Transitions') }}
                    </span>
                    <ArrowRightLeft :class="styles.metricIcon" />
                </div>
                <div :class="styles.metricValue">
                    {{
                        props.tracker.summary.search +
                        props.tracker.summary.navigation
                    }}
                </div>
                <div :class="styles.metricSub">
                    {{ props.tracker.summary.search }} {{ t('searches') }} /
                    {{ props.tracker.summary.navigation }} {{ t('hops') }}
                </div>
            </div>

            <div :class="styles.metricCard">
                <div :class="styles.metricHeader">
                    <span :class="styles.metricLabel">
                        {{ t('Avg Dwell Time') }}
                    </span>
                    <Clock :class="styles.metricIcon" />
                </div>
                <div :class="styles.metricValue">
                    {{
                        (props.tracker.summary.avg_duration_ms / 1000).toFixed(
                            1,
                        )
                    }}s
                </div>
                <div :class="styles.metricSub">
                    {{ props.tracker.summary.avg_duration_ms }} ms
                </div>
            </div>
        </div>

        <div :class="styles.gridThree">
            <div :class="styles.cardPanel">
                <div :class="styles.cardTitle">
                    {{ t('Top Clicked Targets') }}
                </div>
                <div
                    v-if="props.tracker.topClicks.length"
                    :class="styles.listStack"
                >
                    <div
                        v-for="click in props.tracker.topClicks"
                        :key="`${click.slug}-${click.target_label}`"
                        :class="styles.listRow"
                    >
                        <span :class="styles.listLabel">
                            {{ click.target_label }}
                        </span>
                        <Badge variant="secondary">{{ click.count }}</Badge>
                    </div>
                </div>
                <div v-else :class="styles.emptyBox">
                    {{ t('No click behavior events recorded yet.') }}
                </div>
            </div>

            <div :class="styles.cardPanel">
                <div :class="styles.cardTitle">
                    {{ t('Top Search Queries') }}
                </div>
                <div
                    v-if="props.tracker.topSearches.length"
                    :class="styles.listStack"
                >
                    <div
                        v-for="item in props.tracker.topSearches"
                        :key="item.query"
                        :class="styles.listRow"
                    >
                        <span :class="styles.listLabel">
                            <Search :class="styles.iconXs" />
                            {{ item.query }}
                        </span>
                        <Badge variant="secondary">{{ item.count }}</Badge>
                    </div>
                </div>
                <div v-else :class="styles.emptyBox">
                    {{ t('No search queries recorded yet.') }}
                </div>
            </div>

            <div :class="styles.cardPanel">
                <div :class="styles.cardTitle">{{ t('Page Transitions') }}</div>
                <div
                    v-if="props.tracker.topTransitions.length"
                    :class="styles.listStack"
                >
                    <div
                        v-for="hop in props.tracker.topTransitions"
                        :key="`${hop.from_slug}-${hop.to_slug}`"
                        :class="styles.listRow"
                    >
                        <span :class="styles.listLabel">
                            /{{ hop.from_slug }} -> /{{ hop.to_slug }}
                        </span>
                        <Badge variant="secondary">{{ hop.count }}</Badge>
                    </div>
                </div>
                <div v-else :class="styles.emptyBox">
                    {{ t('No navigation transitions recorded yet.') }}
                </div>
            </div>
        </div>

        <div :class="styles.tableCard">
            <div :class="styles.tableScroll">
                <table :class="styles.table">
                    <thead :class="styles.thead">
                        <tr>
                            <th :class="styles.th">{{ t('Type') }}</th>
                            <th :class="styles.th">{{ t('Page Slug') }}</th>
                            <th :class="styles.th">{{ t('Detail') }}</th>
                            <th :class="styles.th">{{ t('Device') }}</th>
                            <th :class="styles.th">{{ t('Duration') }}</th>
                            <th :class="styles.th">{{ t('Timestamp') }}</th>
                        </tr>
                    </thead>
                    <tbody :class="styles.tbody">
                        <tr
                            v-for="event in filteredEvents"
                            :key="event.id"
                            :class="styles.tr"
                        >
                            <td :class="styles.td">
                                <Badge variant="outline">
                                    {{ event.event_type }}
                                </Badge>
                            </td>
                            <td :class="styles.tdMono">/{{ event.slug }}</td>
                            <td :class="styles.td">
                                <span v-if="event.event_type === 'scroll'">
                                    {{ event.scroll_depth ?? 0 }}%
                                </span>
                                <span v-else-if="event.event_type === 'click'">
                                    {{ event.target_label ?? '-' }}
                                </span>
                                <span v-else-if="event.event_type === 'search'">
                                    {{ event.search_query ?? '-' }}
                                </span>
                                <span v-else>
                                    /{{ event.from_slug ?? '-' }} -> /{{
                                        event.to_slug ?? '-'
                                    }}
                                </span>
                            </td>
                            <td :class="styles.td">
                                {{ event.device_type }} ({{
                                    event.locale.toUpperCase()
                                }})
                            </td>
                            <td :class="styles.td">
                                {{ event.duration_ms }} ms
                            </td>
                            <td :class="styles.td">
                                {{
                                    event.created_at
                                        ? new Date(
                                              event.created_at,
                                          ).toLocaleString()
                                        : '-'
                                }}
                            </td>
                        </tr>
                        <tr v-if="filteredEvents.length === 0">
                            <td colspan="6" :class="styles.emptyBox">
                                {{ t('No telemetry events available yet.') }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
