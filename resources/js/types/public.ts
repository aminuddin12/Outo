export type PublicLink = {
    title: string;
    href: string;
    description?: string;
};

export type PublicFooterColumn = {
    title: string;
    links: PublicLink[];
};

export type PublicSiteMetadata = {
    brandName: string;
    tagline: string;
    navItems: PublicLink[];
    footerColumns: PublicFooterColumn[];
    copyright: string;
};

export type PublicAction = {
    label: string;
    href: string;
};

export type PublicMediaData = {
    title: string;
    caption: string;
    badge: string;
    ratio: 'video' | 'wide' | 'square';
    src: string | null;
    alt: string;
};

export type PublicHeroSection = {
    id: string;
    type: 'hero';
    badge: string;
    heading: string;
    subheading: string;
    primaryAction: PublicAction;
    secondaryAction?: PublicAction;
    media: PublicMediaData;
};

export type PublicFeatureItem = {
    title: string;
    badge: string;
    description: string;
};

export type PublicFeaturesSection = {
    id: string;
    type: 'features';
    badge: string;
    heading: string;
    subheading: string;
    items: PublicFeatureItem[];
};

export type PublicHighlightItem = {
    label: string;
    detail: string;
};

export type PublicShowcaseSection = {
    id: string;
    type: 'showcase';
    badge: string;
    heading: string;
    subheading: string;
    highlights: PublicHighlightItem[];
    action: PublicAction;
    media: PublicMediaData;
};

export type PublicArticleItem = {
    title: string;
    category: string;
    date: string;
    excerpt: string;
    href: string;
};

export type PublicArticlesSection = {
    id: string;
    type: 'articles';
    badge: string;
    heading: string;
    subheading: string;
    items: PublicArticleItem[];
};

export type PublicFaqItem = {
    question: string;
    answer: string;
};

export type PublicFaqSection = {
    id: string;
    type: 'faq';
    badge: string;
    heading: string;
    subheading: string;
    items: PublicFaqItem[];
};

export type PublicCtaSection = {
    id: string;
    type: 'cta';
    badge: string;
    heading: string;
    subheading: string;
    primaryAction: PublicAction;
    secondaryAction?: PublicAction;
};

export type PublicSectionBlock =
    | PublicHeroSection
    | PublicFeaturesSection
    | PublicShowcaseSection
    | PublicArticlesSection
    | PublicFaqSection
    | PublicCtaSection;

export type PublicSectionType = PublicSectionBlock['type'];

export type PublicPageData = {
    slug: string;
    title: string;
    description: string;
    sections: PublicSectionBlock[];
};
