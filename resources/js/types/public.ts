export type PublicLink = {
    id?: string;
    title: string;
    href: string;
    description?: string;
    badge?: string | null;
    openInNewTab?: boolean;
};

export type PublicFooterColumn = {
    id?: string;
    title: string;
    links: PublicLink[];
};

export type PublicCtaAction = {
    label: string;
    href: string;
    variant?: string;
};

export type PublicSiteMetadata = {
    brandName: string;
    tagline: string;
    logoUrl?: string | null;
    styleVariant?: string;
    ctaActions?: PublicCtaAction[];
    defaultEntrySlug?: string;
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

export type PublicContactField = {
    key: string;
    label: string;
    type: 'text' | 'email' | 'tel' | 'textarea';
    placeholder?: string;
    required?: boolean;
};

export type PublicContactSection = {
    id: string;
    type: 'contact';
    badge: string;
    heading: string;
    subheading: string;
    fields: PublicContactField[];
    submitLabel?: string;
    formSlug?: string;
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
    | PublicCtaSection
    | PublicContactSection;

export type PublicSectionType = PublicSectionBlock['type'];

export type PublicTrackingMetadata = {
    enabled: boolean;
    googleAnalyticsId: string | null;
    googleTagManagerId: string | null;
    metaPixelId: string | null;
    customEvents: string[];
};

export type PublicSeoMetadata = {
    title: string;
    description: string;
    keywords: string;
    canonicalUrl: string;
    robots: string;
    og: {
        title: string;
        description: string;
        image: string | null;
        type: string;
        url: string;
    };
    structuredData: Record<string, unknown>;
    tracking: PublicTrackingMetadata;
};

export type PublicAdSlot = {
    id: number;
    key: string;
    name: string;
    placement:
        | 'header_banner'
        | 'between_sections'
        | 'sidebar'
        | 'footer_banner'
        | 'inline';
    format: 'banner' | 'card' | 'native' | 'leaderboard';
    badge: string | null;
    title: string;
    description: string | null;
    ctaLabel: string | null;
    targetUrl: string;
    rawTargetUrl: string;
    imageUrl: string | null;
    sponsorName: string | null;
};

export type PublicPageData = {
    slug: string;
    locale?: string;
    title: string;
    description: string;
    site?: PublicSiteMetadata;
    seo?: PublicSeoMetadata | null;
    adSlots?: PublicAdSlot[];
    tags?: string[];
    rhythm?: 'compact' | 'default' | 'spacious';
    sections: PublicSectionBlock[];
};
