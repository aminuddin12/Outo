<script setup lang="ts">
import 'quill/dist/quill.snow.css';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useI18n } from '@/composables/useI18n';
import editorConfig from '@/configs/main/editor.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type { MainEditorPreset } from '@/types';

type Props = {
    modelValue?: string;
    preset?: MainEditorPreset;
    placeholder?: string;
    size?: keyof typeof editorConfig.variants.size;
    readOnly?: boolean;
};

const props = withDefaults(defineProps<Props>(), {
    modelValue: '',
    preset: 'article',
    placeholder: '',
    size: 'normal',
    readOnly: false,
});

const { t } = useI18n();

const emit = defineEmits<{
    'update:modelValue': [value: string];
}>();

const editorElement = ref<HTMLElement | null>(null);
let quillInstance: {
    root: HTMLElement;
    enable: (enabled: boolean) => void;
    on: (event: string, handler: () => void) => void;
    clipboard: { dangerouslyPasteHTML: (html: string) => void };
} | null = null;
let isInternalChange = false;

const styles = computed(() =>
    resolveSlotClasses(editorConfig, {
        size: props.size,
    }),
);

const toolbarFor = (preset: MainEditorPreset): unknown[] => {
    if (preset === 'chat') {
        return [
            ['bold', 'italic', 'underline', 'code'],
            [{ list: 'ordered' }, { list: 'bullet' }],
            ['link', 'clean'],
        ];
    }

    if (preset === 'email') {
        return [
            [{ header: [2, 3, false] }],
            ['bold', 'italic', 'underline', 'strike'],
            [{ color: [] }, { align: [] }],
            [{ list: 'ordered' }, { list: 'bullet' }],
            ['link', 'clean'],
        ];
    }

    return [
        [{ header: [1, 2, 3, false] }],
        ['bold', 'italic', 'underline', 'strike'],
        ['blockquote', 'code-block'],
        [{ list: 'ordered' }, { list: 'bullet' }],
        [{ align: [] }],
        ['link', 'clean'],
    ];
};

const mountQuill = async (): Promise<void> => {
    if (!editorElement.value || typeof window === 'undefined') {
        return;
    }

    const { default: Quill } = await import('quill');

    if (!editorElement.value) {
        return;
    }

    const instance = new Quill(editorElement.value, {
        theme: 'snow',
        placeholder: t(props.placeholder || 'Write content here...'),
        readOnly: props.readOnly,
        modules: {
            toolbar: toolbarFor(props.preset),
        },
    });

    if (props.modelValue) {
        isInternalChange = true;
        instance.clipboard.dangerouslyPasteHTML(props.modelValue);
        isInternalChange = false;
    }

    instance.on('text-change', () => {
        if (isInternalChange) {
            return;
        }

        const html = instance.root.innerHTML;
        emit('update:modelValue', html === '<p><br></p>' ? '' : html);
    });

    quillInstance = instance;
};

watch(
    () => props.modelValue,
    (nextValue) => {
        if (!quillInstance) {
            return;
        }

        const currentHtml = quillInstance.root.innerHTML;
        const normalizedCurrent =
            currentHtml === '<p><br></p>' ? '' : currentHtml;

        if ((nextValue ?? '') !== normalizedCurrent) {
            isInternalChange = true;
            quillInstance.clipboard.dangerouslyPasteHTML(nextValue ?? '');
            isInternalChange = false;
        }
    },
);

watch(
    () => props.readOnly,
    (readonly) => {
        quillInstance?.enable(!readonly);
    },
);

onMounted(() => {
    void mountQuill();
});

onBeforeUnmount(() => {
    quillInstance = null;
});
</script>

<template>
    <div :class="styles.editorShell">
        <div ref="editorElement" :class="styles.editorMount" />
    </div>
</template>
