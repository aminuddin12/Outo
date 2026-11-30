<script setup lang="ts">
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import editorConfig from '@/configs/main/editor.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type { EditorFieldSchema, MainEditorPreset } from '@/types';
import RichTextEditor from './RichTextEditor.vue';

type Props = {
    fields: EditorFieldSchema[];
    draft: Record<string, unknown>;
    idPrefix?: string;
    columns?: keyof typeof editorConfig.variants.columns;
    size?: keyof typeof editorConfig.variants.size;
    activePreset?: MainEditorPreset;
};

const props = withDefaults(defineProps<Props>(), {
    idPrefix: 'editor',
    columns: '2',
    size: 'normal',
    activePreset: undefined,
});

const emit = defineEmits<{
    updateField: [name: string, value: unknown];
}>();

const styles = computed(() =>
    resolveSlotClasses(editorConfig, {
        columns: props.columns,
        size: props.size,
    }),
);

const fieldContainerClass = (colSpan?: 1 | 2): string =>
    resolveSlotClasses(editorConfig, {
        columns: props.columns,
        fieldSpan: colSpan === 2 ? '2' : '1',
    }).field;

const stringVal = (name: string): string => String(props.draft[name] ?? '');

const boolVal = (name: string): boolean => Boolean(props.draft[name]);

const tagsArray = (name: string): string[] => {
    const val = props.draft[name];
    if (Array.isArray(val)) {
        return val.map((item) => String(item));
    }

    if (typeof val === 'string' && val.trim() !== '') {
        return val
            .split(',')
            .map((item) => item.trim())
            .filter(Boolean);
    }

    return [];
};

const handleTagsInput = (name: string, raw: string | number): void => {
    emit(
        'updateField',
        name,
        String(raw)
            .split(',')
            .map((item) => item.trim())
            .filter(Boolean),
    );
};
</script>

<template>
    <div :class="styles.fieldsGrid">
        <div
            v-for="field in props.fields"
            :key="field.name"
            :class="fieldContainerClass(field.colSpan)"
        >
            <Label :for="`${props.idPrefix}-${field.name}`">
                {{ $t(field.label) }}
            </Label>

            <RichTextEditor
                v-if="field.type === 'richtext'"
                :model-value="stringVal(field.name)"
                :preset="props.activePreset ?? field.preset ?? 'article'"
                :placeholder="
                    field.placeholder ? $t(field.placeholder) : undefined
                "
                :size="props.size"
                @update:model-value="emit('updateField', field.name, $event)"
            />

            <textarea
                v-else-if="field.type === 'textarea'"
                :id="`${props.idPrefix}-${field.name}`"
                :value="stringVal(field.name)"
                :placeholder="
                    field.placeholder ? $t(field.placeholder) : undefined
                "
                :class="styles.textarea"
                @input="
                    emit(
                        'updateField',
                        field.name,
                        ($event.target as HTMLTextAreaElement).value,
                    )
                "
            />

            <Select
                v-else-if="field.type === 'select'"
                :model-value="stringVal(field.name)"
                @update:model-value="emit('updateField', field.name, $event)"
            >
                <SelectTrigger :id="`${props.idPrefix}-${field.name}`">
                    <SelectValue
                        :placeholder="
                            field.placeholder
                                ? $t(field.placeholder)
                                : $t('Select...')
                        "
                    />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem
                        v-for="option in field.options ?? []"
                        :key="option.value"
                        :value="option.value"
                    >
                        {{ $t(option.label) }}
                    </SelectItem>
                </SelectContent>
            </Select>

            <div
                v-else-if="field.type === 'checkbox'"
                :class="styles.checkboxRow"
            >
                <Checkbox
                    :id="`${props.idPrefix}-${field.name}`"
                    :model-value="boolVal(field.name)"
                    @update:model-value="
                        emit('updateField', field.name, Boolean($event))
                    "
                />
                <Label :for="`${props.idPrefix}-${field.name}`">
                    {{
                        field.placeholder
                            ? $t(field.placeholder)
                            : $t(field.label)
                    }}
                </Label>
            </div>

            <div v-else-if="field.type === 'tags'">
                <Input
                    :id="`${props.idPrefix}-${field.name}`"
                    :model-value="tagsArray(field.name).join(', ')"
                    :placeholder="
                        field.placeholder
                            ? $t(field.placeholder)
                            : $t('Comma-separated tags')
                    "
                    @update:model-value="handleTagsInput(field.name, $event)"
                />
                <div
                    v-if="tagsArray(field.name).length > 0"
                    :class="styles.tagsWrap"
                >
                    <Badge
                        v-for="tag in tagsArray(field.name)"
                        :key="tag"
                        variant="secondary"
                    >
                        {{ tag }}
                    </Badge>
                </div>
            </div>

            <Input
                v-else
                :id="`${props.idPrefix}-${field.name}`"
                :type="field.type"
                :model-value="stringVal(field.name)"
                :placeholder="
                    field.placeholder ? $t(field.placeholder) : undefined
                "
                @update:model-value="emit('updateField', field.name, $event)"
            />
        </div>
    </div>
</template>
