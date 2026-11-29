<script setup lang="ts">
import type { CmsMediaRecord, CmsPageRecord, CmsSectionRecord } from '@/types';
import { SectionBuilder } from '../builder';

type Props = {
    sections: CmsSectionRecord[];
    pages: CmsPageRecord[];
    media: CmsMediaRecord[];
    locales: string[];
};

const props = defineProps<Props>();

const emit = defineEmits<{
    'update:sections': [sections: CmsSectionRecord[]];
    'update:media': [media: CmsMediaRecord[]];
    notify: [payload: { tone: 'success' | 'error'; message: string }];
}>();
</script>

<template>
    <SectionBuilder
        :sections="props.sections"
        :pages="props.pages"
        :media="props.media"
        :locales="props.locales"
        @update:sections="(value) => emit('update:sections', value)"
        @update:media="(value) => emit('update:media', value)"
        @notify="(payload) => emit('notify', payload)"
    />
</template>
