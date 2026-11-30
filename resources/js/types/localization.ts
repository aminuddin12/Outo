export type LocalizationLocaleOption = {
    code: string;
    name: string;
    native: string;
    regional: string;
    isDefault: boolean;
    isFallback: boolean;
    installed: boolean;
};

export type SharedLocalization = {
    currentLocale: string;
    contentLocale: string;
    defaultLocale: string;
    fallbackLocale: string;
    supportedLocales: LocalizationLocaleOption[];
    uiLocalizationEnabled: boolean;
    contentLocalizationEnabled: boolean;
    localizedRoutesEnabled: boolean;
    autoDetectLocale: boolean;
    availableUrls: Record<string, string>;
    messages?: Record<string, string>;
};
