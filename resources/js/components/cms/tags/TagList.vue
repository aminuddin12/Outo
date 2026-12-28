<script setup lang="ts">
import { ref } from 'vue';
import { useHttp } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useI18n } from '@/composables/useI18n';
import tagsRoute from '@/routes/api/v1/cms/tags';
import type { CmsTagRecord } from '@/types/cms';

const { t } = useI18n();

const props = defineProps<{
    tags: CmsTagRecord[];
}>();

const emit = defineEmits<{
    (e: 'refresh'): void;
}>();

const showCreateModal = ref(false);
const editingTag = ref<CmsTagRecord | null>(null);
const name = ref('');
const type = ref('general');
const submitting = ref(false);
const error = ref<string | null>(null);

const http = useHttp({
    name: '',
    type: 'general',
});

const openCreate = () => {
    editingTag.value = null;
    name.value = '';
    type.value = 'general';
    error.value = null;
    showCreateModal.value = true;
};

const openEdit = (tag: CmsTagRecord) => {
    editingTag.value = tag;
    name.value = tag.name;
    type.value = tag.type || 'general';
    error.value = null;
    showCreateModal.value = true;
};

const saveTag = async () => {
    submitting.value = true;
    error.value = null;
    try {
        http.name = name.value;
        http.type = type.value;

        if (editingTag.value) {
            await http.patch(tagsRoute.update.url(editingTag.value.id));
        } else {
            await http.post(tagsRoute.store.url());
        }

        showCreateModal.value = false;
        emit('refresh');
    } catch (e: unknown) {
        const err = e as { message?: string };
        error.value = err?.message || 'Failed to save tag.';
    } finally {
        submitting.value = false;
    }
};

const deleteTag = async (tag: CmsTagRecord) => {
    if (!confirm(`Delete tag "${tag.name}"?`)) {
        return;
    }
    try {
        await useHttp().delete(tagsRoute.destroy.url(tag.id));
        emit('refresh');
    } catch (e: unknown) {
        const err = e as { message?: string };
        alert(err?.message || 'Failed to delete tag.');
    }
};
</script>

<template>
    <div class="space-y-4">
        <div class="flex justify-between items-center">
            <h3 class="text-lg font-medium">Tags Management</h3>
            <Button @click="openCreate">Create Tag</Button>
        </div>

        <div class="border rounded-md divide-y">
            <div v-for="tag in props.tags" :key="tag.id" class="p-3 flex justify-between items-center">
                <div>
                    <span class="font-semibold">{{ tag.name }}</span>
                    <span class="ml-2 text-xs text-muted-foreground bg-muted px-2 py-0.5 rounded">{{ tag.type }}</span>
                    <span class="ml-3 text-xs text-muted-foreground">Usage: {{ tag.usage_count }}</span>
                </div>
                <div class="space-x-2">
                    <Button variant="outline" size="sm" @click="openEdit(tag)">Edit</Button>
                    <Button variant="destructive" size="sm" @click="deleteTag(tag)">Delete</Button>
                </div>
            </div>
            <div v-if="props.tags.length === 0" class="p-6 text-center text-muted-foreground">
                No tags found.
            </div>
        </div>

        <!-- Modal -->
        <div v-if="showCreateModal" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
            <div class="bg-background rounded-lg p-6 max-w-md w-full space-y-4">
                <h4 class="text-lg font-semibold">{{ editingTag ? 'Edit Tag' : 'Create Tag' }}</h4>
                <div class="space-y-2">
                    <Label for="tagName">Name</Label>
                    <Input id="tagName" v-model="name" placeholder="Tag Name" />
                </div>
                <div class="space-y-2">
                    <Label for="tagType">Type</Label>
                    <Input id="tagType" v-model="type" placeholder="Tag Type" />
                </div>
                <p v-if="error" class="text-sm text-red-600">{{ error }}</p>
                <div class="flex justify-end space-x-2 pt-2">
                    <Button variant="outline" @click="showCreateModal = false">Cancel</Button>
                    <Button :disabled="submitting" @click="saveTag">{{ submitting ? 'Saving...' : 'Save' }}</Button>
                </div>
            </div>
        </div>
    </div>
</template>
