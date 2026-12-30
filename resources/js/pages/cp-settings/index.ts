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
    appearance: Appearance,
    language: Language,
    security: Security,
    api: Api,
    developer: Developer,
    'third-party': ThirdParty,
    'ads-slot': AdsSlot,
    'cms-layout': CmsLayout,
};

export const cpSettingModuleMetadata: Record<string, { title: string; description?: string }> = {
    'company-profile': { title: 'Company Profile' },
    appearance: { title: 'Appearance', description: 'Pengaturan tampilan umum situs' },
    language: { title: 'Language', description: 'Pengaturan bahasa dan lokalisasi' },
    security: { title: 'Security', description: 'Pengaturan keamanan dan blokir IP' },
    api: { title: 'API', description: 'Kredensial dan endpoint API platform' },
    developer: { title: 'Developer', description: 'Diagnosis dan informasi lingkungan' },
    'third-party': { title: 'Third Party', description: 'Integrasi layanan pihak ketiga' },
    'ads-slot': { title: 'Ad Slots', description: 'Manajemen slot iklan' },
    'cms-layout': { title: 'CMS Layout', description: 'Konfigurasi layout CMS' },
};

export { Main };
export default Main;
