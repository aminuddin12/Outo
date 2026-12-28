<script setup lang="ts">
import { ref } from 'vue';
import { useHttp } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import pagesRoute from '@/routes/api/v1/cms/pages';
import type { CmsPageRecord } from '@/types/cms';

const props = defineProps<{
    page: CmsPageRecord;
}>();

const emit = defineEmits<{
    (e: 'updated', page: CmsPageRecord): void;
}>();

const showModal = ref(false);
const publishedAt = ref('');
const loading = ref(false);
const error = ref<string | null>(null);

const publishNow = async () => {
    loading.value = true;
    error.value = null;
    try {
        const res = await useHttp().post(pagesRoute.publish.url({ publicPage: props.page.id }));
        emit('updated', res as CmsPageRecord);
        showModal.value = false;
    } catch (e: unknown) {
        const err = e as { message?: string };
        error.value = err?.message || 'Failed to publish page.';
    } finally {
        loading.value = false;
    }
};

const unpublish = async () => {
    loading.value = true;
    error.value = null;
    try {
        const res = await useHttp().post(pagesRoute.unpublish.url({ publicPage: props.page.id }));
        emit('updated', res as CmsPageRecord);
        showModal.value = false;
    } catch (e: unknown) {
        const err = e as { message?: string };
        error.value = err?.message || 'Failed to unpublish page.';
    } finally {
        loading.value = false;
    }
};

const schedulePublish = async () => {
    if (!publishedAt.value) return;
    loading.value = true;
    error.value = null;
    try {
        const http = useHttp({ published_at: publishedAt.value });
        const res = await http.post(pagesRoute.schedule.url({ publicPage: props.page.id }));
        emit('updated', res as CmsPageRecord);
        showModal.value = false;
    } catch (e: unknown) {
        const err = e as { message?: string };
        error.value = err?.message || 'Failed to schedule publication.';
    } finally {
        loading.value = false;
    }
};
</script>

<template>
    <div class="inline-flex space-x-2">
        <Button variant="outline" size="sm" @click="showModal = true">Publishing Options</Button>

        <!-- Modal -->
        <div v-if="showModal" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
            <div class="bg-background rounded-lg p-6 max-w-md w-full space-y-4">
                <h4 class="text-lg font-semibold">Publishing Workflow for "{{ props.page.title }}"</h4>

                <div class="space-y-4 pt-2">
                    <div class="flex space-x-2">
                        <Button class="flex-1" :disabled="loading" @click="publishNow">Publish Now</Button>
                        <Button variant="outline" class="flex-1" :disabled="loading" @click="unpublish">Unpublish</Button>
                    </div>

                    <div class="border-t pt-4 space-y-2">
                        <Label for="scheduleDate">Schedule Publication</Label>
                        <Input id="scheduleDate" v-model="publishedAt" type="datetime-local" />
                        <Button variant="secondary" class="w-full mt-2" :disabled="loading || !publishedAt" @click="schedulePublish">
                            Schedule
                        </Button>
                    </div>
                </div>

                <p v-if="error" class="text-sm text-red-600">{{ error }}</p>

                <div class="flex justify-end pt-2">
                    <Button variant="outline" @click="showModal = false">Close</Button>
                </div>
            </div>
        </div>
    </div>
</template>
