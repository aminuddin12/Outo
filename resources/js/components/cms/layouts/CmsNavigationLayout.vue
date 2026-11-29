<script setup lang="ts">
import type { CmsNavigationRecord, CmsPageRecord } from '@/types';
import { NavigationBuilder } from '../builder';

type Props = {
    navigations: CmsNavigationRecord[];
    pages: CmsPageRecord[];
};

const props = defineProps<Props>();

const emit = defineEmits<{
    'update:navigations': [items: CmsNavigationRecord[]];
    'update:pages': [pages: CmsPageRecord[]];
    notify: [payload: { tone: 'success' | 'error'; message: string }];
}>();
</script>

<template>
    <NavigationBuilder
        :navigations="props.navigations"
        :pages="props.pages"
        @update:navigations="(value) => emit('update:navigations', value)"
        @update:pages="(value) => emit('update:pages', value)"
        @notify="(payload) => emit('notify', payload)"
    />
</template>
