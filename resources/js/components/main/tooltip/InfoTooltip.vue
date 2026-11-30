<script setup lang="ts">
import { Info } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import tooltipConfig from '@/configs/main/tooltip.json';
import { resolveSlotClasses } from '@/lib/variantConfig';

type Props = {
    title?: string;
    description: string;
    label?: string;
    tone?: keyof typeof tooltipConfig.variants.tone;
};

const props = withDefaults(defineProps<Props>(), {
    title: undefined,
    label: '',
    tone: 'default',
});

const styles = computed(() =>
    resolveSlotClasses(tooltipConfig, {
        tone: props.tone,
    }),
);
</script>

<template>
    <TooltipProvider :delay-duration="150">
        <Tooltip>
            <TooltipTrigger as-child>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    :class="styles.trigger"
                    :aria-label="
                        props.label ? $t(props.label) : $t('More information')
                    "
                >
                    <Info :class="styles.icon" aria-hidden="true" />
                    <span :class="styles.srOnly">{{
                        props.label ? $t(props.label) : $t('More information')
                    }}</span>
                </Button>
            </TooltipTrigger>
            <TooltipContent :class="styles.content">
                <p v-if="props.title" :class="styles.title">
                    {{ props.title }}
                </p>
                <p :class="styles.description">{{ props.description }}</p>
            </TooltipContent>
        </Tooltip>
    </TooltipProvider>
</template>
