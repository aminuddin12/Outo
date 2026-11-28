import type { Component } from 'vue';
import {
    AutomationSectionLayout,
    ComponentsSectionLayout,
    LayoutsSectionLayout,
    ModulesSectionLayout,
    PagesSectionLayout,
} from '@/components/main/layouts';
import type { MainLayoutVariant } from '@/types';

export const mainSectionLayouts: Record<MainLayoutVariant, Component> = {
    pages: PagesSectionLayout,
    layouts: LayoutsSectionLayout,
    modules: ModulesSectionLayout,
    automation: AutomationSectionLayout,
    components: ComponentsSectionLayout,
};

export { default as MainPage } from './main.vue';
