<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import editorConfig from '@/configs/main/editor.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type { EditorFieldSchema, MainEditorPreset } from '@/types';
import EditorFieldGroup from './EditorFieldGroup.vue';

type Props = {
    title: string;
    description?: string;
    fields: EditorFieldSchema[];
    modelValue: Record<string, unknown>;
    submitLabel?: string;
    mode?: 'card' | 'dialog';
    open?: boolean;
    columns?: keyof typeof editorConfig.variants.columns;
    size?: keyof typeof editorConfig.variants.size;
    activePreset?: MainEditorPreset;
};

const props = withDefaults(defineProps<Props>(), {
    description: undefined,
    submitLabel: 'Save Changes',
    mode: 'card',
    open: false,
    columns: '2',
    size: 'normal',
    activePreset: undefined,
});

const emit = defineEmits<{
    'update:open': [value: boolean];
    'update:modelValue': [value: Record<string, unknown>];
    submit: [payload: Record<string, unknown>];
}>();

const styles = computed(() =>
    resolveSlotClasses(editorConfig, {
        columns: props.columns,
        size: props.size,
    }),
);

const draft = reactive<Record<string, unknown>>({});
const savedFeedback = ref('');

watch(
    () => [props.modelValue, props.open] as const,
    ([incoming]) => {
        Object.keys(draft).forEach((key) => {
            delete draft[key];
        });
        Object.entries(incoming ?? {}).forEach(([key, value]) => {
            draft[key] = Array.isArray(value) ? [...value] : value;
        });
        savedFeedback.value = '';
    },
    { immediate: true, deep: true },
);

const handleFieldUpdate = (name: string, value: unknown): void => {
    draft[name] = value;
};

const handleSubmit = (): void => {
    const snapshot = { ...draft };
    emit('update:modelValue', snapshot);
    emit('submit', snapshot);
    savedFeedback.value = 'Changes applied.';

    if (props.mode === 'dialog') {
        emit('update:open', false);
    }
};
</script>

<template>
    <Dialog
        v-if="props.mode === 'dialog'"
        :open="props.open"
        @update:open="emit('update:open', Boolean($event))"
    >
        <DialogContent :class="styles.dialogContent">
            <DialogHeader>
                <DialogTitle>{{ props.title }}</DialogTitle>
                <DialogDescription v-if="props.description">
                    {{ props.description }}
                </DialogDescription>
            </DialogHeader>

            <EditorFieldGroup
                :fields="props.fields"
                :draft="draft"
                id-prefix="dialog-editor"
                :columns="props.columns"
                :size="props.size"
                :active-preset="props.activePreset"
                @update-field="handleFieldUpdate"
            />

            <DialogFooter>
                <Button
                    type="button"
                    variant="outline"
                    @click="emit('update:open', false)"
                >
                    {{ $t('Cancel') }}
                </Button>
                <Button
                    type="button"
                    data-test="dynamic-editor-submit"
                    @click="handleSubmit"
                >
                    {{ $t(props.submitLabel) }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>

    <Card v-else :class="styles.card">
        <CardHeader :class="styles.header">
            <div :class="styles.headerText">
                <CardTitle>{{ $t(props.title) }}</CardTitle>
                <CardDescription v-if="props.description">
                    {{ $t(props.description) }}
                </CardDescription>
            </div>
            <Badge variant="outline">
                {{ $t(props.activePreset ?? 'Dynamic Form') }}
            </Badge>
        </CardHeader>

        <CardContent :class="styles.body">
            <EditorFieldGroup
                :fields="props.fields"
                :draft="draft"
                id-prefix="inline-editor"
                :columns="props.columns"
                :size="props.size"
                :active-preset="props.activePreset"
                @update-field="handleFieldUpdate"
            />
        </CardContent>

        <CardFooter :class="styles.footer">
            <span v-if="savedFeedback" :class="styles.statusText">{{
                $t(savedFeedback)
            }}</span>
            <span v-else />
            <div :class="styles.actions">
                <Button type="button" @click="handleSubmit">
                    {{ $t(props.submitLabel) }}
                </Button>
            </div>
        </CardFooter>
    </Card>
</template>
