<script setup lang="ts">
import { Eye, Globe, MapPin, Minus, Plus, RotateCcw } from '@lucide/vue';
import { geoEquirectangular, geoGraticule10, geoPath } from 'd3-geo';
import { feature } from 'topojson-client';
import type { Topology } from 'topojson-specification';
import { computed, ref, watch } from 'vue';
import worldTopology from 'world-atlas/countries-110m.json';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/composables/useI18n';
import worldMapConfig from '@/configs/analitics/world-map.json';
import { formatDateFirst, resolveUserTypeLabel } from '@/lib/dateTime';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type { TrackingMapPoint, TrackingVisitorProfile } from '@/types';

type RegionKey = 'global' | 'asia' | 'europe' | 'americas';

type Props = {
    points: TrackingMapPoint[];
    selectedPointId?: string | null;
};

const props = withDefaults(defineProps<Props>(), {
    selectedPointId: null,
});

const emit = defineEmits<{
    'select-point': [point: TrackingMapPoint];
    'inspect-visitor': [visitor: TrackingVisitorProfile];
}>();

const { t } = useI18n();
const styles = computed(() => resolveSlotClasses(worldMapConfig));

const width = 960;
const height = 480;

const zoom = ref(1);
const panX = ref(0);
const panY = ref(0);
const activeRegion = ref<RegionKey>('global');
const isDragging = ref(false);
const dragOrigin = ref<{ x: number; y: number } | null>(null);
const hoveredPoint = ref<{
    point: TrackingMapPoint;
    x: number;
    y: number;
} | null>(null);

const activePoint = ref<TrackingMapPoint | null>(props.points[0] ?? null);

watch(
    () => props.points,
    (nextPoints) => {
        if (nextPoints.length === 0) {
            activePoint.value = null;

            return;
        }

        if (props.selectedPointId) {
            const matched = nextPoints.find(
                (p) => p.id === props.selectedPointId,
            );
            if (matched) {
                activePoint.value = matched;

                return;
            }
        }

        if (
            !activePoint.value ||
            !nextPoints.some((p) => p.id === activePoint.value?.id)
        ) {
            activePoint.value = nextPoints[0];
        }
    },
    { immediate: true },
);

watch(
    () => props.selectedPointId,
    (nextId) => {
        if (!nextId) {
            return;
        }
        const matched = props.points.find((p) => p.id === nextId);
        if (matched) {
            activePoint.value = matched;
        }
    },
);

const projection = computed(() =>
    geoEquirectangular().fitSize([width, height], { type: 'Sphere' } as never),
);

const pathGenerator = computed(() => geoPath(projection.value));

const worldCountries = computed(() => {
    const topology = worldTopology as unknown as Topology;
    const countriesObj = topology.objects.countries;
    const geoJson = feature(topology, countriesObj as never) as unknown as {
        features?: Array<{
            id?: string | number;
            geometry: unknown;
            properties?: Record<string, unknown>;
        }>;
    };

    return (geoJson.features ?? []).map((feat, idx) => ({
        id: feat.id ?? idx,
        d: pathGenerator.value(feat as never) ?? '',
    }));
});

const graticulePath = computed(
    () => pathGenerator.value(geoGraticule10() as never) ?? '',
);

const projectedPoints = computed(() =>
    props.points
        .map((point) => {
            const coords = projection.value([point.longitude, point.latitude]);
            if (!coords) {
                return null;
            }

            return {
                point,
                cx: coords[0],
                cy: coords[1],
                radius: Math.min(
                    11,
                    Math.max(4.5, 4 + Math.sqrt(point.total_records)),
                ),
            };
        })
        .filter((item): item is NonNullable<typeof item> => item !== null),
);

const transformMatrix = computed(
    () =>
        `translate(${width / 2 + panX.value} ${height / 2 + panY.value}) scale(${zoom.value}) translate(${-width / 2} ${-height / 2})`,
);

const setRegion = (region: RegionKey): void => {
    activeRegion.value = region;
    if (region === 'global') {
        zoom.value = 1;
        panX.value = 0;
        panY.value = 0;
    } else if (region === 'asia') {
        zoom.value = 2.1;
        panX.value = -290;
        panY.value = -20;
    } else if (region === 'europe') {
        zoom.value = 2.5;
        panX.value = -60;
        panY.value = 150;
    } else if (region === 'americas') {
        zoom.value = 1.8;
        panX.value = 250;
        panY.value = 0;
    }
};

const adjustZoom = (delta: number): void => {
    zoom.value = Math.min(
        5,
        Math.max(1, Number((zoom.value + delta).toFixed(2))),
    );
};

const handlePointerDown = (event: PointerEvent): void => {
    isDragging.value = true;
    dragOrigin.value = { x: event.clientX, y: event.clientY };
};

const handlePointerMove = (event: PointerEvent): void => {
    if (!isDragging.value || !dragOrigin.value) {
        return;
    }

    const dx = event.clientX - dragOrigin.value.x;
    const dy = event.clientY - dragOrigin.value.y;
    dragOrigin.value = { x: event.clientX, y: event.clientY };

    panX.value = Math.max(-450, Math.min(450, panX.value + dx));
    panY.value = Math.max(-250, Math.min(250, panY.value + dy));
};

const handlePointerUp = (): void => {
    isDragging.value = false;
    dragOrigin.value = null;
};

const selectMapPoint = (point: TrackingMapPoint): void => {
    activePoint.value = point;
    emit('select-point', point);
};

const handlePinHover = (event: MouseEvent, point: TrackingMapPoint): void => {
    const stage = (event.currentTarget as SVGElement)?.closest('div');
    const rect = stage?.getBoundingClientRect();
    if (!rect) {
        return;
    }

    hoveredPoint.value = {
        point,
        x: Math.min(
            rect.width - 180,
            Math.max(12, event.clientX - rect.left + 12),
        ),
        y: Math.max(12, event.clientY - rect.top - 12),
    };
};

const clearPinHover = (): void => {
    hoveredPoint.value = null;
};

const regions: { key: RegionKey; label: string }[] = [
    { key: 'global', label: 'Global' },
    { key: 'asia', label: 'Asia' },
    { key: 'europe', label: 'Europe' },
    { key: 'americas', label: 'Americas' },
];
</script>

<template>
    <div :class="styles.root">
        <div :class="styles.mapColumn">
            <div :class="styles.mapToolbar">
                <div :class="styles.mapToolbarLeft">
                    <Globe :class="styles.iconSm" />
                    <button
                        v-for="region in regions"
                        :key="region.key"
                        type="button"
                        :class="
                            activeRegion === region.key
                                ? styles.regionBtnActive
                                : styles.regionBtnIdle
                        "
                        @click="setRegion(region.key)"
                    >
                        {{ t(region.label) }}
                    </button>
                </div>

                <div :class="styles.mapToolbarRight">
                    <Button
                        variant="outline"
                        size="sm"
                        @click="adjustZoom(0.4)"
                    >
                        <Plus :class="styles.iconXs" />
                    </Button>
                    <Button
                        variant="outline"
                        size="sm"
                        @click="adjustZoom(-0.4)"
                    >
                        <Minus :class="styles.iconXs" />
                    </Button>
                    <Button
                        variant="outline"
                        size="sm"
                        @click="setRegion('global')"
                    >
                        <RotateCcw :class="styles.iconXs" />
                    </Button>
                </div>
            </div>

            <div :class="styles.mapStage">
                <svg
                    :viewBox="`0 0 ${width} ${height}`"
                    preserveAspectRatio="none"
                    :class="styles.mapSvg"
                    @pointerdown="handlePointerDown"
                    @pointermove="handlePointerMove"
                    @pointerup="handlePointerUp"
                    @pointerleave="handlePointerUp"
                >
                    <rect
                        x="0"
                        y="0"
                        :width="width"
                        :height="height"
                        :class="styles.mapBackdrop"
                    />
                    <g :transform="transformMatrix">
                        <path :d="graticulePath" :class="styles.mapGraticule" />
                        <path
                            v-for="country in worldCountries"
                            :key="country.id"
                            :d="country.d"
                            :class="styles.mapCountry"
                        />

                        <g
                            v-for="item in projectedPoints"
                            :key="item.point.id"
                            :class="styles.pinGroup"
                            @click.stop="selectMapPoint(item.point)"
                            @mouseenter="handlePinHover($event, item.point)"
                            @mouseleave="clearPinHover"
                        >
                            <circle
                                :cx="item.cx"
                                :cy="item.cy"
                                :r="item.radius + 4"
                                :class="styles.pinHalo"
                            />
                            <circle
                                :cx="item.cx"
                                :cy="item.cy"
                                :r="item.radius"
                                :class="
                                    activePoint?.id === item.point.id
                                        ? styles.pinCoreActive
                                        : item.point.blocked_count > 0
                                          ? styles.pinCoreBlocked
                                          : styles.pinCore
                                "
                            />
                            <text
                                :x="item.cx + item.radius + 3"
                                :y="item.cy + 3"
                                :class="styles.pinCountLabel"
                            >
                                {{ item.point.city }} ({{
                                    item.point.total_records
                                }})
                            </text>
                        </g>
                    </g>
                </svg>

                <div
                    v-if="hoveredPoint"
                    :class="styles.tooltipBox"
                    :style="{
                        left: `${hoveredPoint.x}px`,
                        top: `${hoveredPoint.y}px`,
                    }"
                >
                    <div :class="styles.tooltipTitle">
                        {{ hoveredPoint.point.city }},
                        {{ hoveredPoint.point.country_name }}
                    </div>
                    <div :class="styles.tooltipMeta">
                        {{ hoveredPoint.point.continent || 'Asia' }} ·
                        {{ hoveredPoint.point.region_name || '-' }}
                    </div>
                    <div :class="styles.tooltipMeta">
                        {{ hoveredPoint.point.unique_visitors }}
                        {{ t('visitors') }} ·
                        {{ hoveredPoint.point.total_records }}
                        {{ t('records') }}
                    </div>
                    <div :class="styles.tooltipMeta">
                        {{ hoveredPoint.point.latitude.toFixed(4) }},
                        {{ hoveredPoint.point.longitude.toFixed(4) }}
                    </div>
                </div>
            </div>

            <div :class="styles.mapLegend">
                <div :class="styles.legendItems">
                    <span :class="styles.legendDot">
                        <span :class="styles.dotPrimary" />
                        <span>{{ t('Active Location Pin') }}</span>
                    </span>
                    <span :class="styles.legendDot">
                        <span :class="styles.dotSelected" />
                        <span>{{ t('Selected Pin') }}</span>
                    </span>
                    <span :class="styles.legendDot">
                        <span :class="styles.dotBlocked" />
                        <span>{{ t('Contains Blocked Alerts') }}</span>
                    </span>
                </div>
                <span>{{
                    t('Click any geo pin to inspect tracked users')
                }}</span>
            </div>
        </div>

        <div :class="styles.detailColumn">
            <div :class="styles.detailHeader">
                <div>
                    <div :class="styles.detailTitle">
                        <span v-if="activePoint">
                            {{ activePoint.city }},
                            {{ activePoint.country_name }}
                        </span>
                        <span v-else>{{ t('Location User Details') }}</span>
                    </div>
                    <div :class="styles.detailSubtitle">
                        <span v-if="activePoint">
                            {{ activePoint.unique_visitors }}
                            {{ t('tracked visitors') }} ·
                            {{ activePoint.visits_count }} {{ t('visits') }} ·
                            {{ activePoint.actions_count }} {{ t('actions') }}
                        </span>
                        <span v-else>
                            {{ t('Select a map point to inspect visitors') }}
                        </span>
                    </div>
                </div>
                <MapPin :class="styles.iconSm" />
            </div>

            <div v-if="activePoint" :class="styles.detailBody">
                <div :class="styles.chipRow">
                    <Badge variant="outline">
                        {{ activePoint.continent || 'Asia' }} ·
                        {{ activePoint.country_code }}
                    </Badge>
                    <Badge
                        v-if="
                            activePoint.district && activePoint.district !== '-'
                        "
                        variant="outline"
                    >
                        {{ activePoint.district }}
                    </Badge>
                    <Badge
                        v-if="
                            activePoint.village && activePoint.village !== '-'
                        "
                        variant="outline"
                    >
                        {{ activePoint.village }}
                    </Badge>
                    <Badge variant="secondary">
                        TZ: {{ activePoint.timezone }}
                    </Badge>
                    <Badge
                        v-for="lang in activePoint.languages"
                        :key="lang"
                        variant="outline"
                    >
                        {{ String(lang).toUpperCase() }}
                    </Badge>
                </div>

                <div
                    v-for="visitor in activePoint.visitors"
                    :key="visitor.visitor_key"
                    :class="styles.visitorCard"
                >
                    <div :class="styles.visitorHeader">
                        <div>
                            <div :class="styles.visitorName">
                                {{ visitor.user_name }}
                            </div>
                            <div :class="styles.visitorMeta">
                                {{ t(resolveUserTypeLabel(visitor)) }} ·
                                {{ visitor.user_email || visitor.ip_masked }}
                            </div>
                        </div>
                        <Button
                            variant="outline"
                            size="sm"
                            @click="emit('inspect-visitor', visitor)"
                        >
                            <Eye :class="styles.iconXs" />
                            <span>{{ t('Detail') }}</span>
                        </Button>
                    </div>

                    <div :class="styles.chipRow">
                        <Badge variant="secondary">
                            {{ visitor.device_type }} · {{ visitor.browser }}
                        </Badge>
                        <Badge variant="outline">
                            {{ visitor.os }}
                        </Badge>
                        <Badge variant="outline">
                            {{ String(visitor.language).toUpperCase() }}
                        </Badge>
                    </div>

                    <div :class="styles.visitorMeta">
                        {{ t('Pages') }}:
                        {{
                            visitor.pages_visited.map((p) => `/${p}`).join(', ')
                        }}
                    </div>
                    <div :class="styles.visitorMeta">
                        {{ t('Last seen') }}:
                        {{ formatDateFirst(visitor.last_seen_at) }}
                    </div>
                </div>
            </div>

            <div v-else :class="styles.emptyPanel">
                {{
                    t(
                        'No geo tracking points recorded yet. Visit public pages to populate map telemetry.',
                    )
                }}
            </div>
        </div>
    </div>
</template>
