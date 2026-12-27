import type { Component } from 'vue';
import {
    CallToActionSection,
    ContactSection,
    EditorialFeedSection,
    FaqSection,
    FeatureGridSection,
    HeroSection,
    MediaShowcaseSection,
} from '@/components/cms/section';
import type { PublicSectionType } from '@/types';

export const publicSectionRegistry: Record<PublicSectionType, Component> = {
    hero: HeroSection,
    features: FeatureGridSection,
    showcase: MediaShowcaseSection,
    articles: EditorialFeedSection,
    faq: FaqSection,
    contact: ContactSection,
    cta: CallToActionSection,
};

export { default as PublicMainPage } from './main.vue';
