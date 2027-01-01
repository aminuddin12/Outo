import type { Component } from 'vue';
import {
    AdsSlot,
    Api,
    Appearance,
    CompanyProfile,
    CmsLayout,
    Developer,
    Language,
    Security,
    ThirdParty,
} from '@/components/cp-settings';
import Main from './main.vue';

export const cpSettingModules: Record<string, Component> = {
    'company-profile': CompanyProfile,
    appearance: Appearance,
    language: Language,
    security: Security,
    api: Api,
    developer: Developer,
    'third-party': ThirdParty,
    'ads-slot': AdsSlot,
    'cms-layout': CmsLayout,
};

export const cpSettingModuleMetadata: Record<
    string,
    { title: string; description?: string }
> = {
    'company-profile': {
        title: 'Company Profile',
        description:
            'Manage your organization identity, business registration, and contact details',
    },
    appearance: {
        title: 'Appearance',
        description: 'General site appearance and public entry settings',
    },
    language: {
        title: 'Language',
        description: 'Language and localization settings',
    },
    security: {
        title: 'Security',
        description: 'Security settings and IP blocking',
    },
    api: {
        title: 'API',
        description: 'Platform API credentials and endpoints',
    },
    developer: {
        title: 'Developer',
        description: 'Diagnostics and environment information',
    },
    'third-party': {
        title: 'Third Party',
        description: 'Third-party service integrations',
    },
    'ads-slot': {
        title: 'Ad Slots',
        description: 'Ad slot management',
    },
    'cms-layout': {
        title: 'CMS Layout',
        description: 'CMS layout configuration',
    },
};

export { Main };
export default Main;
