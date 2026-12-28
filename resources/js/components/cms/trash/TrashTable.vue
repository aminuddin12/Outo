<script setup lang="ts">
import { ref } from 'vue';
import { useHttp } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import trashRoute from '@/routes/api/v1/cms/trash';
import type { CmsPageRecord } from '@/types/cms';

const props = defineProps<{
    pages: CmsPageRecord[];
}>();

const emit = defineEmits<{
    (e: 'refresh'): void;
}>();

const restoringId = ref<number | null>(null);

const restorePage = async (page: CmsPageRecord) => {
    restoringId.value = page.id;
    try {
        await useHttp().post(trashRoute.pages.restore.url(page.id));
        emit('refresh');
    } catch (e: unknown) {
        const err = e as { message?: string };
        alert(err?.message || 'Failed to restore page.');
    } finally {
        restoringId.value = null;
    }
};
</script>

<template>
    <div class="space-y-4">
        <h3 class="text-lg font-medium">Trash & Recovery</h3>
        <div class="border rounded-md divide-y">
            <div v-for="page in props.pages" :key="page.id" class="p-4 flex justify-between items-center">
                <div>
                    <h4 class="font-semibold">{{ page.title }}</h4>
                    <p class="text-xs text-muted-foreground">Slug: {{ page.slug }} | Deleted at: {{ page.deleted_at || 'N/A' }}</p>
                </div>
                <div>
                    <Button variant="outline" size="sm" :disabled="restoringId === page.id" @click="restorePage(page)">
                        {{ restoringId === page.id ? 'Restoring...' : 'Restore' }}
                    </Button>
                </div>
            </div>
            <div v-if="props.pages.length === 0" class="p-6 text-center text-muted-foreground">
                Trash is empty.
            </div>
        </div>
    </div>
</template>
