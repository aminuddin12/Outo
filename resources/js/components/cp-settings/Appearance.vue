<script setup lang="ts">
import DynamicSettingForm from './DynamicSettingForm.vue';

type Props = {
    category?: any;
    groups?: any[];
    settings?: any[];
};

const props = defineProps<Props>();
</script>

<template>
    <DynamicSettingForm
        :category="props.category"
        :groups="props.groups"
        :settings="props.settings"
    />
</template>
