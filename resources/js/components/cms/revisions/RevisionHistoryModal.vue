<script setup lang="ts">
import { ref } from 'vue';
import { useHttp } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import pagesRoute from '@/routes/api/v1/cms/pages';
import type { CmsPageRecord, CmsRevisionRecord } from '@/types/cms';

const props = defineProps<{
    page: CmsPageRecord;
}>();

const revisions = ref<CmsRevisionRecord[]>([]);
const showModal = ref(false);
const loading = ref(false);

const loadRevisions = async () => {
    loading.value = true;
    showModal.value = true;
    try {
        const res = (await useHttp().get(`/api/v1/cms/pages/${props.page.id}/revisions`)) as { data?: CmsRevisionRecord[] };
        revisions.value = res?.data ?? [];
    } catch {
        revisions.value = [];
    } finally {
        loading.value = false;
    }
};

const restoreRevision = async (revId: number) => {
    if (!confirm('Restore this revision?')) return;
    try {
        await useHttp().post(`/api/v1/cms/pages/${props.page.id}/revisions/${revId}/restore`);
        alert('Revision restored successfully.');
        showModal.value = false;
    } catch (e: unknown) {
        const err = e as { message?: string };
        alert(err?.message || 'Failed to restore revision.');
    }
};
</script>

<template>
    <div>
        <Button variant="outline" size="sm" @click="loadRevisions">Revision History</Button>

        <div v-if="showModal" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
            <div class="bg-background rounded-lg p-6 max-w-lg w-full max-h-[80vh] flex flex-col space-y-4">
                <h4 class="text-lg font-semibold">Revision History</h4>
                <div class="flex-1 overflow-y-auto divide-y">
                    <div v-for="rev in revisions" :key="rev.id" class="py-3 flex justify-between items-center">
                        <div>
                            <p class="font-medium text-sm">Revision #{{ rev.revision_number }}</p>
                            <p class="text-xs text-muted-foreground">By {{ rev.user_name || 'System' }} on {{ rev.created_at }}</p>
                        </div>
                        <Button size="sm" variant="outline" @click="restoreRevision(rev.id)">Restore</Button>
                    </div>
                    <div v-if="loading" class="text-center py-6 text-muted-foreground">Loading revisions...</div>
                    <div v-if="!loading && revisions.length === 0" class="text-center py-6 text-muted-foreground">No revisions found.</div>
                </div>
                <div class="flex justify-end pt-2">
                    <Button variant="outline" @click="showModal = false">Close</Button>
                </div>
            </div>
        </div>
    </div>
</template>
