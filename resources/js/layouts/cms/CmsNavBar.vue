<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Globe, Menu } from '@lucide/vue';
import { computed } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import LanguageButton from '@/components/LanguageButton.vue';
import { SearchDialog } from '@/components/search';
import ThemeButton from '@/components/ThemeButton.vue';
import { Button } from '@/components/ui/button';
import {
    NavigationMenu,
    NavigationMenuItem,
    NavigationMenuList,
    navigationMenuTriggerStyle,
} from '@/components/ui/navigation-menu';
import {
    Sheet,
    SheetContent,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { useI18n } from '@/composables/useI18n';
import cmsLayoutConfig from '@/configs/cms/layout.json';
import { cn } from '@/lib/utils';
import { resolveSlotClasses } from '@/lib/variantConfig';
import { dashboard, login, register } from '@/routes';
import type { PublicSiteMetadata } from '@/types';

type Props = {
    site?: PublicSiteMetadata;
};

const props = defineProps<Props>();

const page = usePage();
const { t } = useI18n();
const styles = computed(() => resolveSlotClasses(cmsLayoutConfig));
const { isCurrentUrl } = useCurrentUrl();

const siteMeta = computed<PublicSiteMetadata>(() => {
    if (props.site) {
        return props.site;
    }

    if (page.props.site) {
        return page.props.site;
    }

    return {
        brandName: page.props.name || 'Outo',
        tagline: t('Modular Content & Operations Platform'),
        navItems: [
            { title: t('Home'), href: '/' },
            { title: t('Services'), href: '/services' },
            { title: t('Articles'), href: '/articles' },
            { title: t('About'), href: '/about' },
            { title: t('Contact'), href: '/contact' },
        ],
        footerColumns: [],
        copyright: '',
    };
});

const isAuthenticated = computed<boolean>(() => Boolean(page.props.auth?.user));

const searchItems = computed(() =>
    siteMeta.value.navItems.map((item) => ({
        id: `public-${item.href}`,
        title: item.title,
        href: item.href,
        group: t('Public Pages'),
        icon: Globe,
    })),
);

const desktopNavClass = (href: string): string =>
    cn(
        navigationMenuTriggerStyle(),
        styles.value.desktopNavLink,
        isCurrentUrl(href) ? styles.value.desktopNavLinkActive : undefined,
    );

const mobileNavClass = (href: string): string =>
    cn(
        styles.value.mobileNavLink,
        isCurrentUrl(href) ? styles.value.mobileNavLinkActive : undefined,
    );
</script>

<template>
    <header :class="styles.navbarWrapper">
        <div :class="styles.navbarInner">
            <div :class="styles.navbarLeft">
                <div :class="styles.mobileTriggerWrap">
                    <Sheet>
                        <SheetTrigger as-child>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                :class="styles.mobileMenuButton"
                                :aria-label="$t('Open navigation menu')"
                            >
                                <Menu
                                    :class="styles.menuIcon"
                                    aria-hidden="true"
                                />
                            </Button>
                        </SheetTrigger>
                        <SheetContent
                            side="left"
                            :class="styles.mobileSheetContent"
                        >
                            <SheetHeader :class="styles.mobileHeader">
                                <SheetTitle :class="styles.brandName">
                                    {{ siteMeta.brandName }}
                                </SheetTitle>
                            </SheetHeader>

                            <nav
                                :class="styles.mobileNav"
                                :aria-label="$t('Public mobile navigation')"
                            >
                                <Link
                                    v-for="item in siteMeta.navItems"
                                    :key="item.href"
                                    :href="item.href"
                                    :class="mobileNavClass(item.href)"
                                >
                                    {{ item.title }}
                                </Link>
                            </nav>

                            <div :class="styles.mobileActions">
                                <Button
                                    v-if="isAuthenticated"
                                    as-child
                                    variant="default"
                                >
                                    <Link :href="dashboard()">{{
                                        t('Dashboard')
                                    }}</Link>
                                </Button>
                                <template v-else>
                                    <Button as-child variant="outline">
                                        <Link :href="login()">{{
                                            t('Log in')
                                        }}</Link>
                                    </Button>
                                    <Button as-child variant="default">
                                        <Link :href="register()">{{
                                            t('Register')
                                        }}</Link>
                                    </Button>
                                </template>
                            </div>
                        </SheetContent>
                    </Sheet>
                </div>

                <Link href="/" :class="styles.brandLink">
                    <AppLogoIcon :class="styles.brandLogo" />
                    <span :class="styles.brandName">{{
                        siteMeta.brandName
                    }}</span>
                </Link>

                <NavigationMenu
                    :class="styles.desktopNav"
                    :aria-label="$t('Primary public navigation')"
                >
                    <NavigationMenuList :class="styles.desktopNavList">
                        <NavigationMenuItem
                            v-for="item in siteMeta.navItems"
                            :key="item.href"
                        >
                            <Link
                                :href="item.href"
                                :class="desktopNavClass(item.href)"
                            >
                                {{ item.title }}
                            </Link>
                        </NavigationMenuItem>
                    </NavigationMenuList>
                </NavigationMenu>
            </div>

            <div :class="styles.navbarRight">
                <SearchDialog :items="searchItems" />
                <LanguageButton mode="public" />
                <ThemeButton />

                <div :class="styles.authActions">
                    <Button
                        v-for="cta in siteMeta.ctaActions ?? []"
                        :key="`${cta.label}-${cta.href}`"
                        as-child
                        variant="secondary"
                        size="sm"
                    >
                        <Link :href="cta.href">{{ cta.label }}</Link>
                    </Button>
                    <Button
                        v-if="isAuthenticated"
                        as-child
                        variant="outline"
                        size="sm"
                    >
                        <Link :href="dashboard()">{{ t('Dashboard') }}</Link>
                    </Button>
                    <template v-else>
                        <Button as-child variant="ghost" size="sm">
                            <Link :href="login()">{{ t('Log in') }}</Link>
                        </Button>
                        <Button as-child variant="default" size="sm">
                            <Link :href="register()">{{ t('Register') }}</Link>
                        </Button>
                    </template>
                </div>
            </div>
        </div>
    </header>
</template>
