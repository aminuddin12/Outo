<script setup lang="ts">
import { Check, Copy, ImagePlus, Trash2, UploadCloud } from '@lucide/vue';
import { computed, ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useI18n } from '@/composables/useI18n';
import builderConfig from '@/configs/cms/builder.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type { CmsMediaRecord, CmsPageRecord } from '@/types';

type Props = {
    media: CmsMediaRecord[];
    pages: CmsPageRecord[];
    defaultPageId?: number;
    selectable?: boolean;
};

const props = withDefaults(defineProps<Props>(), {
    defaultPageId: undefined,
    selectable: false,
});

const emit = defineEmits<{
    uploaded: [item: CmsMediaRecord];
    deleted: [id: number];
    select: [item: CmsMediaRecord];
}>();

const { t } = useI18n();
const styles = computed(() => resolveSlotClasses(builderConfig));

const fileInputRef = ref<HTMLInputElement | null>(null);
const selectedPageId = ref<string>(
    String(props.defaultPageId ?? props.pages[0]?.id ?? ''),
);
const collectionName = ref<'gallery' | 'og_image' | 'creative'>('gallery');
const isUploading = ref(false);
const errorMessage = ref('');
const copiedId = ref<number | null>(null);

const formatBytes = (bytes: number): string => {
    if (bytes < 1024) {
        return `${bytes} B`;
    }
    if (bytes < 1024 * 1024) {
        return `${(bytes / 1024).toFixed(1)} KB`;
    }

    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
};

const uploadFile = async (file: File): Promise<void> => {
    isUploading.value = true;
    errorMessage.value = '';

    try {
        const formData = new FormData();
        formData.append('file', file);
        formData.append('collection', collectionName.value);
        if (selectedPageId.value) {
            formData.append('public_page_id', selectedPageId.value);
        }

        const response = await fetch('/api/v1/cms/media', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
            },
            body: formData,
        });

        const json = (await response.json().catch(() => ({}))) as {
            data?: CmsMediaRecord;
            message?: string;
        };

        if (!response.ok || !json.data) {
            errorMessage.value =
                json.message ?? t('Unable to upload media file.');

            return;
        }

        emit('uploaded', json.data);
    } catch {
        errorMessage.value = t('Network error while uploading media.');
    } finally {
        isUploading.value = false;
        if (fileInputRef.value) {
            fileInputRef.value.value = '';
        }
    }
};

const handleFileInput = (event: Event): void => {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0];
    if (file) {
        void uploadFile(file);
    }
};

const handleDrop = (event: DragEvent): void => {
    const file = event.dataTransfer?.files?.[0];
    if (file) {
        void uploadFile(file);
    }
};

const handleDelete = async (id: number): Promise<void> => {
    try {
        const response = await fetch(`/api/v1/cms/media/${id}`, {
            method: 'DELETE',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
            },
        });

        if (response.ok) {
            emit('deleted', id);
        }
    } catch {
        errorMessage.value = t('Unable to delete media asset.');
    }
};

const copyOptimizedUrl = async (item: CmsMediaRecord): Promise<void> => {
    const targetUrl = item.optimized_url || item.url;
    if (navigator.clipboard) {
        await navigator.clipboard.writeText(targetUrl);
        copiedId.value = item.id;
        window.setTimeout(() => {
            copiedId.value = null;
        }, 1500);
    }
};
</script>

<template>
    <div :class="styles.stackCol">
        <div :class="styles.twoCols">
            <div :class="styles.fieldGroup">
                <Label>{{ t('Target Page') }}</Label>
                <Select v-model="selectedPageId">
                    <SelectTrigger>
                        <SelectValue :placeholder="t('Select page')" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem
                            v-for="pageItem in pages"
                            :key="pageItem.id"
                            :value="String(pageItem.id)"
                        >
                            {{ pageItem.title }} (/{{ pageItem.slug }})
                        </SelectItem>
                    </SelectContent>
                </Select>
            </div>

            <div :class="styles.fieldGroup">
                <Label>{{ t('Collection') }}</Label>
                <Select v-model="collectionName">
                    <SelectTrigger>
                        <SelectValue :placeholder="t('Collection')" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="gallery">{{
                            t('Gallery (WebP)')
                        }}</SelectItem>
                        <SelectItem value="og_image">{{
                            t('OpenGraph Image')
                        }}</SelectItem>
                        <SelectItem value="creative">{{
                            t('Ad Creative')
                        }}</SelectItem>
                    </SelectContent>
                </Select>
            </div>
        </div>

        <div
            :class="styles.mediaDropzone"
            @dragover.prevent
            @drop.prevent="handleDrop"
        >
            <UploadCloud :class="styles.iconSm" />
            <p :class="styles.cardTitle">
                {{
                    t(
                        'Drop image here or upload for automatic WebP & thumb optimization',
                    )
                }}
            </p>
            <p :class="styles.cardMeta">
                {{
                    t(
                        'JPG, PNG, WEBP, SVG, GIF up to 5 MB via Spatie MediaLibrary',
                    )
                }}
            </p>
            <input
                ref="fileInputRef"
                type="file"
                accept="image/*"
                :class="styles.hiddenInput"
                @change="handleFileInput"
            />
            <Button
                type="button"
                variant="outline"
                size="sm"
                :disabled="isUploading"
                @click="fileInputRef?.click()"
            >
                <ImagePlus :class="styles.iconXs" />
                <span>{{
                    isUploading
                        ? t('Optimizing & Uploading...')
                        : t('Choose Image')
                }}</span>
            </Button>
            <p v-if="errorMessage" :class="styles.cardMeta">
                {{ errorMessage }}
            </p>
        </div>

        <div v-if="media.length > 0" :class="styles.mediaGrid">
            <div v-for="item in media" :key="item.id" :class="styles.mediaCard">
                <div :class="styles.mediaThumb">
                    <img
                        :src="item.thumb_url || item.optimized_url || item.url"
                        :alt="item.name"
                        :class="styles.mediaImg"
                    />
                </div>
                <div :class="styles.mediaMeta">
                    <div>
                        <p :class="styles.mediaName">{{ item.name }}</p>
                        <div :class="styles.rowFlex">
                            <Badge variant="outline">
                                {{ item.collection_name }}
                            </Badge>
                            <span :class="styles.cardMeta">
                                {{ formatBytes(item.size) }}
                            </span>
                        </div>
                    </div>
                    <div :class="styles.rowFlex">
                        <Button
                            v-if="selectable"
                            type="button"
                            size="sm"
                            variant="secondary"
                            @click="emit('select', item)"
                        >
                            {{ t('Use') }}
                        </Button>
                        <Button
                            type="button"
                            size="icon"
                            variant="ghost"
                            @click="copyOptimizedUrl(item)"
                        >
                            <Check
                                v-if="copiedId === item.id"
                                :class="styles.iconXs"
                            />
                            <Copy v-else :class="styles.iconXs" />
                        </Button>
                        <Button
                            type="button"
                            size="icon"
                            variant="ghost"
                            @click="handleDelete(item.id)"
                        >
                            <Trash2 :class="styles.iconXs" />
                        </Button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
