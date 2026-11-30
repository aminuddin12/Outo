<script setup lang="ts">
import { computed, reactive, watch } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import widgetGridConfig from '@/configs/main/widget-grid.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type {
    MainCardShape,
    MainDataSourceCatalogItem,
    MainPanelWidgetConfig,
    MainWidgetColSpan,
    MainWidgetSize,
    MainWidgetType,
} from '@/types';

type Props = {
    open: boolean;
    widget?: MainPanelWidgetConfig | null;
    catalog: MainDataSourceCatalogItem[];
};

const props = withDefaults(defineProps<Props>(), {
    widget: null,
});

const emit = defineEmits<{
    'update:open': [value: boolean];
    save: [widget: MainPanelWidgetConfig];
}>();

const styles = computed(() => resolveSlotClasses(widgetGridConfig));

const isEditMode = computed<boolean>(() => Boolean(props.widget));

const defaultVariantByType: Record<MainWidgetType, string> = {
    kpi_cards: 'elevated',
    table: 'default',
    chart: 'bar',
    feature_cards: 'split',
    editor: 'article',
};

const defaultColSpanByType: Record<MainWidgetType, MainWidgetColSpan> = {
    kpi_cards: 12,
    table: 7,
    chart: 5,
    feature_cards: 12,
    editor: 12,
};

const form = reactive<{
    id: string;
    type: MainWidgetType;
    title: string;
    dataSource: string;
    colSpan: string;
    size: MainWidgetSize;
    variant: string;
    cardShape: MainCardShape;
    cardGroup: string;
    maxItems: number;
    visible: boolean;
    order: number;
    cardOrder: string[] | null;
}>({
    id: '',
    type: 'chart',
    title: 'Custom Chart Widget',
    dataSource: 'section_overview',
    colSpan: '6',
    size: 'normal',
    variant: 'bar',
    cardShape: 'rounded',
    cardGroup: 'Overview',
    maxItems: 6,
    visible: true,
    order: 1,
    cardOrder: null,
});

watch(
    () => [props.open, props.widget] as const,
    ([isOpen, editingWidget]) => {
        if (!isOpen) {
            return;
        }

        if (editingWidget) {
            form.id = editingWidget.id;
            form.type = editingWidget.type;
            form.title = editingWidget.title;
            form.dataSource = editingWidget.dataSource ?? 'section_overview';
            form.colSpan = String(editingWidget.colSpan);
            form.size = editingWidget.size;
            form.variant = editingWidget.variant;
            form.cardShape = editingWidget.cardShape ?? 'rounded';
            form.cardGroup = editingWidget.cardGroup ?? '';
            form.maxItems = editingWidget.maxItems ?? 6;
            form.visible = editingWidget.visible;
            form.order = editingWidget.order;
            form.cardOrder = editingWidget.cardOrder ?? null;

            return;
        }

        form.id = `widget-${Date.now()}`;
        form.type = 'chart';
        form.title = 'Live Telemetry Chart';
        form.dataSource = props.catalog[0]?.key ?? 'section_overview';
        form.colSpan = '6';
        form.size = 'normal';
        form.variant = 'bar';
        form.cardShape = 'rounded';
        form.cardGroup = '';
        form.maxItems = 6;
        form.visible = true;
        form.order = 99;
        form.cardOrder = null;
    },
    { immediate: true },
);

const typeOptions: { value: MainWidgetType; label: string }[] = [
    { value: 'kpi_cards', label: 'KPI Metric Cards' },
    { value: 'chart', label: 'Analytics Chart' },
    { value: 'table', label: 'Interactive Data Table' },
    { value: 'feature_cards', label: 'Capability Card Group' },
    { value: 'editor', label: 'Quill Content / Data Editor' },
];

const spanOptions: { value: string; label: string }[] = [
    { value: '3', label: '25% Width (3 cols)' },
    { value: '4', label: '33% Width (4 cols)' },
    { value: '5', label: '42% Width (5 cols)' },
    { value: '6', label: '50% Width (6 cols)' },
    { value: '7', label: '58% Width (7 cols)' },
    { value: '8', label: '66% Width (8 cols)' },
    { value: '12', label: '100% Width (12 cols)' },
];

const sizeOptions: { value: MainWidgetSize; label: string }[] = [
    { value: 'compact', label: 'Compact' },
    { value: 'normal', label: 'Normal' },
    { value: 'tall', label: 'Tall' },
];

const shapeOptions: { value: MainCardShape; label: string }[] = [
    { value: 'rounded', label: 'Rounded (Standard)' },
    { value: 'soft', label: 'Soft Extra-Rounded' },
    { value: 'square', label: 'Square Sharp' },
    { value: 'pill', label: 'Pill Curved' },
];

const variantOptions = computed<{ value: string; label: string }[]>(() => {
    switch (form.type) {
        case 'chart':
            return [
                { value: 'bar', label: 'Bar Chart' },
                { value: 'donut', label: 'Donut Chart' },
                { value: 'trend', label: 'Trend Curve' },
                { value: 'stacked', label: 'Stacked Comparison' },
            ];
        case 'kpi_cards':
            return [
                { value: 'elevated', label: 'Elevated Card' },
                { value: 'outlined', label: 'Outlined Card' },
                { value: 'muted', label: 'Muted Card' },
                { value: 'accent', label: 'Accent Card' },
                { value: 'bordered-left', label: 'Left Accent Border' },
            ];
        case 'feature_cards':
            return [
                { value: 'split', label: '2 Columns' },
                { value: 'triple', label: '3 Columns' },
                { value: 'quad', label: '4 Columns' },
                { value: 'list', label: 'Vertical List' },
            ];
        case 'editor':
            return [
                { value: 'article', label: 'News / Blog / Article (Quill)' },
                { value: 'email', label: 'Email Composer (Quill)' },
                { value: 'chat', label: 'Chat / Quick Note (Quill)' },
            ];
        default:
            return [{ value: 'default', label: 'Default' }];
    }
});

const isCardWidget = computed<boolean>(
    () => form.type === 'kpi_cards' || form.type === 'feature_cards',
);

const selectedSourceMeta = computed<MainDataSourceCatalogItem | undefined>(() =>
    props.catalog.find((item) => item.key === form.dataSource),
);

const handleTypeChange = (value: unknown): void => {
    if (
        value === 'kpi_cards' ||
        value === 'table' ||
        value === 'chart' ||
        value === 'feature_cards' ||
        value === 'editor'
    ) {
        form.type = value;
        form.variant = defaultVariantByType[value];
        if (!isEditMode.value) {
            form.colSpan = String(defaultColSpanByType[value]);
        }
    }
};

const handleSubmit = (): void => {
    const parsedSpan = Number(form.colSpan) as MainWidgetColSpan;

    emit('save', {
        id: form.id,
        type: form.type,
        title: form.title.trim() || 'Custom Widget',
        visible: form.visible,
        order: form.order,
        colSpan: parsedSpan,
        size: form.size,
        variant: form.variant,
        dataSource: form.dataSource,
        cardShape: isCardWidget.value ? form.cardShape : null,
        cardGroup: isCardWidget.value ? form.cardGroup || null : null,
        maxItems: isCardWidget.value ? Number(form.maxItems) || 6 : null,
        cardOrder: isCardWidget.value ? form.cardOrder : null,
    });
    emit('update:open', false);
};
</script>

<template>
    <Dialog
        :open="props.open"
        @update:open="emit('update:open', Boolean($event))"
    >
        <DialogContent>
            <DialogHeader>
                <DialogTitle>
                    {{
                        isEditMode
                            ? $t('Configure Widget')
                            : $t('Add Widget / Card to Panel')
                    }}
                </DialogTitle>
                <DialogDescription>
                    {{
                        $t(
                            'Choose the component type, data source, width, height, and visual card options.',
                        )
                    }}
                </DialogDescription>
            </DialogHeader>

            <div :class="styles.dialogBody">
                <div :class="styles.dialogField">
                    <Label for="widget_title">{{ $t('Widget Title') }}</Label>
                    <Input
                        id="widget_title"
                        v-model="form.title"
                        :placeholder="$t('Enter widget title')"
                    />
                </div>

                <div :class="styles.dialogField">
                    <Label for="widget_data_source">{{
                        $t('Required Data Source')
                    }}</Label>
                    <Select v-model="form.dataSource">
                        <SelectTrigger id="widget_data_source">
                            <SelectValue :placeholder="$t('Select dataset')" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="item in props.catalog"
                                :key="item.key"
                                :value="item.key"
                            >
                                {{ $t(item.label) }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <p
                        v-if="selectedSourceMeta"
                        :class="styles.sourceDescription"
                    >
                        {{ $t(selectedSourceMeta.description) }}
                    </p>
                </div>

                <div :class="styles.dialogGrid">
                    <div :class="styles.dialogField">
                        <Label for="widget_type">{{ $t('Widget Type') }}</Label>
                        <Select
                            :model-value="form.type"
                            @update:model-value="handleTypeChange"
                        >
                            <SelectTrigger id="widget_type">
                                <SelectValue
                                    :placeholder="$t('Select widget type')"
                                />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="option in typeOptions"
                                    :key="option.value"
                                    :value="option.value"
                                >
                                    {{ $t(option.label) }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div :class="styles.dialogField">
                        <Label for="widget_variant">{{
                            $t('Layout / Style Variant')
                        }}</Label>
                        <Select v-model="form.variant">
                            <SelectTrigger id="widget_variant">
                                <SelectValue
                                    :placeholder="$t('Select variant')"
                                />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="option in variantOptions"
                                    :key="option.value"
                                    :value="option.value"
                                >
                                    {{ $t(option.label) }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div :class="styles.dialogField">
                        <Label for="widget_col_span">{{
                            $t('Width Span')
                        }}</Label>
                        <Select v-model="form.colSpan">
                            <SelectTrigger id="widget_col_span">
                                <SelectValue
                                    :placeholder="$t('Select width')"
                                />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="option in spanOptions"
                                    :key="option.value"
                                    :value="option.value"
                                >
                                    {{ $t(option.label) }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div :class="styles.dialogField">
                        <Label for="widget_size">{{
                            $t('Card / Height Size')
                        }}</Label>
                        <Select v-model="form.size">
                            <SelectTrigger id="widget_size">
                                <SelectValue :placeholder="$t('Select size')" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="option in sizeOptions"
                                    :key="option.value"
                                    :value="option.value"
                                >
                                    {{ $t(option.label) }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                </div>

                <div v-if="isCardWidget" :class="styles.dialogGrid">
                    <div :class="styles.dialogField">
                        <Label for="widget_card_shape">{{
                            $t('Card Shape')
                        }}</Label>
                        <Select v-model="form.cardShape">
                            <SelectTrigger id="widget_card_shape">
                                <SelectValue :placeholder="$t('Card shape')" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="option in shapeOptions"
                                    :key="option.value"
                                    :value="option.value"
                                >
                                    {{ $t(option.label) }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div :class="styles.dialogField">
                        <Label for="widget_max_items">{{
                            $t('Max Cards in Group')
                        }}</Label>
                        <Input
                            id="widget_max_items"
                            v-model.number="form.maxItems"
                            type="number"
                            min="1"
                            max="24"
                        />
                    </div>

                    <div :class="styles.dialogField">
                        <Label for="widget_card_group">{{
                            $t('Card Group Name')
                        }}</Label>
                        <Input
                            id="widget_card_group"
                            v-model="form.cardGroup"
                            placeholder="Overview, Security, Metrics"
                        />
                    </div>
                </div>
            </div>

            <DialogFooter>
                <Button
                    type="button"
                    variant="outline"
                    @click="emit('update:open', false)"
                >
                    {{ $t('Cancel') }}
                </Button>
                <Button
                    type="button"
                    data-test="widget-dialog-submit"
                    @click="handleSubmit"
                >
                    {{ isEditMode ? $t('Apply Changes') : $t('Add to Layout') }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
