import type { Component } from 'vue';
import {
    CmsCollectionLayout,
    CmsNavigationLayout,
    CmsPagesLayout,
    CmsSectionsLayout,
} from '@/components/cms/layouts';
import CmsPage from './main.vue';

export const cmsModuleLayouts: Record<string, Component> = {
    pages: CmsPagesLayout,
    sections: CmsSectionsLayout,
    navigation: CmsNavigationLayout,
    articles: CmsCollectionLayout,
    services: CmsCollectionLayout,
    media: CmsCollectionLayout,
    taxonomies: CmsCollectionLayout,
};

export { CmsPage };
export default CmsPage;
