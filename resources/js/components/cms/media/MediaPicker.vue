<script setup lang="ts">
import { ref } from 'vue';
import { useHttp } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import mediaRoute from '@/routes/api/v1/cms/media';
import type { CmsMediaRecord } from '@/types/cms';

const props = defineProps<{
    modelValue?: CmsMediaRecord | null;
}>();

const emit = defineEmits<{
    (e: 'update:modelValue', media: CmsMediaRecord | null): void;
    (e: 'select', media: CmsMediaRecord): void;
}>();

const showPicker = ref(false);
const mediaList = ref<CmsMediaRecord[]>([]);
const loading = ref(false);

const loadMedia = async () => {
    loading.value = true;
    try {
        const res = await useHttp().get(mediaRoute.library.url());
        mediaList.value = (res as { data: CmsMediaRecord[] }).data ?? [];
    } catch {
        mediaList.value = [];
    } finally {
        loading.value = false;
    }
};

const openPicker = () => {
    showPicker.value = true;
    loadMedia();
};

const selectMedia = (media: CmsMediaRecord) => {
    emit('update:modelValue', media);
    emit('select', media);
    showPicker.value = false;
};

const clearMedia = () => {
    emit('update:modelValue', null);
};
</script>

<template>
    <div class="space-y-2">
        <div class="flex items-center space-x-4">
            <div v-if="props.modelValue" class="relative w-24 h-24 border rounded-md overflow-hidden bg-muted flex items-center justify-center">
                <img v-if="props.modelValue.thumb_url || props.modelValue.url" :src="props.modelValue.thumb_url || props.modelValue.url" class="object-cover w-full h-full" alt="Media preview" />
                <span v-else class="text-xs text-muted-foreground">{{ props.modelValue.file_name }}</span>
            </div>
            <div v-else class="w-24 h-24 border rounded-md border-dashed flex items-center justify-center text-xs text-muted-foreground">
                No Media
            </div>
            <div class="space-x-2">
                <Button variant="outline" @click="openPicker">Select Media</Button>
                <Button v-if="props.modelValue" variant="ghost" size="sm" @click="clearMedia">Remove</Button>
            </div>
        </div>

        <!-- Modal -->
        <div v-if="showPicker" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
            <div class="bg-background rounded-lg p-6 max-w-2xl w-full max-h-[80vh] flex flex-col space-y-4">
                <h4 class="text-lg font-semibold">Media Library Picker</h4>
                <div class="flex-1 overflow-y-auto grid grid-cols-4 gap-4 p-2">
                    <div
                        v-for="item in mediaList"
                        :key="item.id"
                        class="border rounded-md p-2 cursor-pointer hover:border-primary flex flex-col items-center space-y-2"
                        @click="selectMedia(item)"
                    >
                        <img :src="item.thumb_url || item.url" class="w-20 h-20 object-cover rounded" alt="Thumbnail" />
                        <span class="text-xs truncate w-full text-center">{{ item.file_name }}</span>
                    </div>
                    <div v-if="loading" class="col-span-4 text-center py-8 text-muted-foreground">Loading media...</div>
                    <div v-if="!loading && mediaList.length === 0" class="col-span-4 text-center py-8 text-muted-foreground">No media found in library.</div>
                </div>
                <div class="flex justify-end pt-2">
                    <Button variant="outline" @click="showPicker = false">Close</Button>
                </div>
            </div>
        </div>
    </div>
</template>
