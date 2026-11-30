<script setup lang="ts">
import { Trash2 } from '@lucide/vue';
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/composables/useI18n';
import workspaceConfig from '@/configs/cms/workspace.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type {
    CmsLayoutConfigData,
    CmsMediaRecord,
    CmsPageRecord,
    CmsSectionRecord,
    CmsTagRecord,
} from '@/types';
import { MediaUploader } from '../builder';

type Props = {
    moduleSlug: string;
    pages: CmsPageRecord[];
    sections: CmsSectionRecord[];
    media: CmsMediaRecord[];
    tags: CmsTagRecord[];
    layoutConfig: CmsLayoutConfigData;
};

const props = defineProps<Props>();

const emit = defineEmits<{
    'update:media': [media: CmsMediaRecord[]];
    'update:tags': [tags: CmsTagRecord[]];
    notify: [payload: { tone: 'success' | 'error'; message: string }];
}>();

const { t } = useI18n();

const styles = computed(() =>
    resolveSlotClasses(workspaceConfig, {
        density: props.layoutConfig.density,
        surface: props.layoutConfig.surface_variant,
    }),
);

const articleSections = computed(() =>
    props.sections.filter((s) => s.type === 'articles'),
);

const serviceSections = computed(() =>
    props.sections.filter(
        (s) => s.type === 'features' || s.type === 'showcase',
    ),
);

const extractItems = (section: CmsSectionRecord): Record<string, unknown>[] => {
    const items = section.payload?.items ?? section.payload?.highlights;

    return Array.isArray(items) ? (items as Record<string, unknown>[]) : [];
};

const handleMediaUploaded = (item: CmsMediaRecord): void => {
    emit('update:media', [item, ...props.media]);
    emit('notify', {
        tone: 'success',
        message: t('Media uploaded with WebP optimization.'),
    });
};

const handleMediaDeleted = (id: number): void => {
    emit(
        'update:media',
        props.media.filter((m) => m.id !== id),
    );
    emit('notify', { tone: 'success', message: t('Media deleted.') });
};

const deleteTag = async (tagId: number): Promise<void> => {
    const response = await fetch(`/api/v1/cms/tags/${tagId}`, {
        method: 'DELETE',
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
    });

    if (response.ok) {
        emit(
            'update:tags',
            props.tags.filter((t) => t.id !== tagId),
        );
        emit('notify', { tone: 'success', message: t('Tag deleted.') });
    }
};
</script>

<template>
    <div :class="styles.dialogForm">
        <div v-if="moduleSlug === 'media'" :class="styles.panelCard">
            <div :class="styles.panelHeader">
                <div :class="styles.panelTitleWrap">
                    <h2 :class="styles.panelTitle">{{ t('Media Library') }}</h2>
                    <p :class="styles.panelDescription">
                        {{
                            t(
                                'Upload and organize optimized public CMS images stored via Spatie MediaLibrary.',
                            )
                        }}
                    </p>
                </div>
            </div>
            <div :class="styles.panelBody">
                <MediaUploader
                    :media="media"
                    :pages="pages"
                    @uploaded="handleMediaUploaded"
                    @deleted="handleMediaDeleted"
                />
            </div>
        </div>

        <div v-else-if="moduleSlug === 'taxonomies'" :class="styles.panelCard">
            <div :class="styles.panelHeader">
                <div :class="styles.panelTitleWrap">
                    <h2 :class="styles.panelTitle">
                        {{ t('Public Tags & Taxonomies') }}
                    </h2>
                    <p :class="styles.panelDescription">
                        {{
                            t(
                                'Tags stored in Spatie Tags across all published and draft pages.',
                            )
                        }}
                    </p>
                </div>
            </div>
            <div :class="styles.tableWrap">
                <table :class="styles.table">
                    <thead>
                        <tr :class="styles.tableHeadRow">
                            <th :class="styles.tableTh">{{ t('Name') }}</th>
                            <th :class="styles.tableTh">{{ t('Slug') }}</th>
                            <th :class="styles.tableTh">{{ t('Type') }}</th>
                            <th :class="styles.tableTh">
                                {{ t('Assigned Pages') }}
                            </th>
                            <th :class="styles.tableTh">{{ t('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="tag in tags"
                            :key="tag.id"
                            :class="styles.tableRow"
                        >
                            <td :class="styles.tableTd">
                                <span :class="styles.rowTitle">
                                    {{ tag.name }}
                                </span>
                            </td>
                            <td :class="styles.tableTd">
                                <Badge variant="outline">{{ tag.slug }}</Badge>
                            </td>
                            <td :class="styles.tableTd">{{ tag.type }}</td>
                            <td :class="styles.tableTd">
                                {{ tag.usage_count }}
                            </td>
                            <td :class="styles.tableTd">
                                <Button
                                    type="button"
                                    size="icon"
                                    variant="destructive"
                                    @click="deleteTag(tag.id)"
                                >
                                    <Trash2 :class="styles.iconXs" />
                                </Button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div v-else-if="moduleSlug === 'articles'" :class="styles.gridCards">
            <div
                v-for="section in articleSections"
                :key="section.id"
                :class="styles.panelCard"
            >
                <div :class="styles.panelHeader">
                    <div :class="styles.panelTitleWrap">
                        <h3 :class="styles.panelTitle">
                            {{
                                String(
                                    section.payload?.heading ??
                                        section.section_key,
                                )
                            }}
                        </h3>
                        <p :class="styles.panelDescription">
                            Page: {{ section.page_title }}
                        </p>
                    </div>
                    <Badge variant="secondary">Articles Block</Badge>
                </div>
                <div :class="styles.panelBody">
                    <div
                        v-for="(item, idx) in extractItems(section)"
                        :key="idx"
                        :class="styles.switchRow"
                    >
                        <div>
                            <p :class="styles.rowTitle">
                                {{ String(item.title ?? 'Article') }}
                            </p>
                            <p :class="styles.rowSub">
                                {{ String(item.category ?? 'Editorial') }} ·
                                {{ String(item.date ?? '') }}
                            </p>
                        </div>
                        <Badge variant="outline">
                            {{ String(item.href ?? '/') }}
                        </Badge>
                    </div>
                </div>
            </div>
        </div>

        <div v-else :class="styles.gridCards">
            <div
                v-for="section in serviceSections"
                :key="section.id"
                :class="styles.panelCard"
            >
                <div :class="styles.panelHeader">
                    <div :class="styles.panelTitleWrap">
                        <h3 :class="styles.panelTitle">
                            {{
                                String(
                                    section.payload?.heading ??
                                        section.section_key,
                                )
                            }}
                        </h3>
                        <p :class="styles.panelDescription">
                            Page: {{ section.page_title }}
                        </p>
                    </div>
                    <Badge variant="secondary">{{ section.type }}</Badge>
                </div>
                <div :class="styles.panelBody">
                    <div
                        v-for="(item, idx) in extractItems(section)"
                        :key="idx"
                        :class="styles.switchRow"
                    >
                        <div>
                            <p :class="styles.rowTitle">
                                {{
                                    String(
                                        item.title ??
                                            item.label ??
                                            'Capability',
                                    )
                                }}
                            </p>
                            <p :class="styles.rowSub">
                                {{
                                    String(
                                        item.description ?? item.detail ?? '',
                                    )
                                }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
