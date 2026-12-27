<script setup lang="ts">
import { computed, ref } from 'vue';
import { useHttp } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import sectionsConfig from '@/configs/cms/sections.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type { PublicContactSection } from '@/types';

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

const submit = async () => {
    submitting.value = true;
    error.value = null;
    try {
        // placeholder: integrate with /api/v1/public/forms/{slug}/submissions
        success.value = true;
    } catch (e) {
        error.value = 'Gagal mengirim pesan. Coba lagi.';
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
                        class="flex min-h-20 w-full rounded-md border border-input bg-background px-3 py-2 text-base shadow-sm placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-50 md:text-sm"
                    />
                    <Input
                        v-else
                        :id="field.key"
                        v-model="form[field.key]"
                        :type="field.type"
                        :placeholder="field.placeholder"
                    />
                </div>
                <Button type="submit" :disabled="submitting">
                    {{ submitting ? 'Mengirim...' : (props.section.submitLabel || 'Kirim') }}
                </Button>
                <p v-if="success" class="text-sm text-green-600">Pesan berhasil dikirim.</p>
                <p v-if="error" class="text-sm text-red-600">{{ error }}</p>
            </form>
        </div>
    </section>
</template>
