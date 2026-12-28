<script setup lang="ts">
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/composables/useI18n';
import type { CmsPageStatus } from '@/types/cms';

const { t } = useI18n();

const props = defineProps<{
    status?: CmsPageStatus | string;
}>();

const badgeClass = computed(() => {
    switch (props.status) {
        case 'published':
            return 'bg-green-100 text-green-800 border-green-200';
        case 'need_review':
            return 'bg-yellow-100 text-yellow-800 border-yellow-200';
        case 'scheduled':
            return 'bg-blue-100 text-blue-800 border-blue-200';
        case 'deleted':
            return 'bg-red-100 text-red-800 border-red-200';
        default:
            return 'bg-gray-100 text-gray-800 border-gray-200';
    }
});

const label = computed(() => {
    return props.status || 'draft';
});
</script>

<template>
    <span :class="['inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border', badgeClass]">
        {{ label }}
    </span>
</template>
