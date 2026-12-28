<script setup lang="ts">
import { computed, ref } from 'vue';
import { useHttp } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useI18n } from '@/composables/useI18n';
import sectionsConfig from '@/configs/cms/sections.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type { PublicContactSection } from '@/types';

const { t } = useI18n();

const props = defineProps<{
    section: PublicContactSection;
    spacing?: keyof typeof sectionsConfig.variants.spacing;
}>();

const styles = computed(() =>
    resolveSlotClasses(sectionsConfig, {
        spacing: props.spacing ?? 'default',
    }),
);

const form = ref<Record<string, string>>({});
const submitting = ref(false);
const success = ref(false);
const error = ref<string | null>(null);
const fieldErrors = ref<Record<string, string>>({});

const http = useHttp<{
    field_data: Record<string, string>;
    submission_token: string;
}>({
    field_data: {},
    submission_token: '',
});

const reset = (): void => {
    form.value = {};
    submitting.value = false;
    success.value = false;
    error.value = null;
    fieldErrors.value = {};
};

const fieldError = (key: string): string | undefined =>
    fieldErrors.value[key];

const submit = async (): Promise<void> => {
    submitting.value = true;
    error.value = null;
    fieldErrors.value = {};

    try {
        const formSlug = props.section.formSlug ?? 'contact';

        http.field_data = form.value;
        http.submission_token = crypto.randomUUID();

        await http.post(`/api/v1/public/forms/${formSlug}/submissions`);

        success.value = true;
        // Don't call reset() here — the success message should persist
        // until the user manually clears it or navigates away.
    } catch (e: unknown) {
        const err = e as {
            response?: {
                data?: { errors?: Record<string, string[]> };
                errors?: Record<string, string[]>;
            };
            message?: string;
        };
        const backendErrors =
            err?.response?.data?.errors ?? err?.response?.errors;
        if (backendErrors) {
            fieldErrors.value = Object.fromEntries(
                Object.entries(backendErrors).map(([key, messages]) => [
                    key.replace(/^field_data\./, ''),
                    Array.isArray(messages) ? messages[0] ?? '' : String(messages),
                ]),
            );
        }
        error.value = err?.message ?? t('cms.forms.error');
    } finally {
        submitting.value = false;
    }
};
</script>

<template>
    <section :class="styles.section" aria-labelledby="contact-heading">
        <div :class="styles.sectionInner">
            <h2 id="contact-heading" :class="styles.sectionTitle">
                {{ props.section.heading }}
            </h2>
            <p v-if="props.section.subheading" :class="styles.sectionSubtitle">
                {{ props.section.subheading }}
            </p>
            <form class="mt-6 grid gap-4 max-w-xl" @submit.prevent="submit">
                <div v-for="field in props.section.fields" :key="field.key" class="grid gap-2">
                    <Label :for="field.key">{{ field.label }}</Label>
                    <textarea
                        v-if="field.type === 'textarea'"
                        :id="field.key"
                        v-model="form[field.key]"
                        :placeholder="field.placeholder"
                        :class="[
                            'flex min-h-20 w-full rounded-md border bg-background px-3 py-2 text-base shadow-sm placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-50 md:text-sm',
                            fieldErrors[field.key] ? 'border-red-500 ring-1 ring-red-500' : 'border-input',
                        ]"
                    />
                    <Input
                        v-else
                        :id="field.key"
                        v-model="form[field.key]"
                        :type="field.type"
                        :placeholder="field.placeholder"
                        :class="{
                            'border-red-500 ring-1 ring-red-500': !!fieldErrors[field.key],
                        }"
                    />
                    <p
                        v-if="fieldErrors[field.key]"
                        class="text-xs text-red-600"
                    >
                        {{ fieldErrors[field.key] }}
                    </p>
                </div>
                <Button type="submit" :disabled="submitting">
                    {{ submitting ? t('cms.forms.sending') : (props.section.submitLabel || t('cms.forms.send')) }}
                </Button>
                <p v-if="success" class="text-sm text-green-600">{{ t('cms.forms.success') }}</p>
                <p v-if="error" class="text-sm text-red-600">{{ error }}</p>
            </form>
        </div>
    </section>
</template>
