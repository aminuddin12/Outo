<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { Badge } from '@/components/ui/badge';
import { useI18n } from '@/composables/useI18n';
import cmsLayoutConfig from '@/configs/cms/layout.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type { PublicSiteMetadata } from '@/types';

type Props = {
    site?: PublicSiteMetadata;
};

const props = defineProps<Props>();

const page = usePage();
const { t } = useI18n();
const styles = computed(() => resolveSlotClasses(cmsLayoutConfig));

const siteMeta = computed<PublicSiteMetadata>(() => {
    if (props.site) {
        return props.site;
    }

    if (page.props.site) {
        return page.props.site;
    }

    return {
        brandName: page.props.name || 'Outo',
        tagline: 'Modular Content & Operations Platform',
        navItems: [],
        footerColumns: [],
        copyright: `© ${new Date().getFullYear()} Outo. All rights reserved.`,
    };
});
</script>

<template>
    <footer :class="styles.footer">
        <div :class="styles.footerInner">
            <div :class="styles.footerGrid">
                <div :class="styles.footerBrandCol">
                    <Link href="/" :class="styles.brandLink">
                        <AppLogoIcon :class="styles.brandLogo" />
                        <span :class="styles.brandName">
                            {{ siteMeta.brandName }}
                        </span>
                    </Link>
                    <p :class="styles.footerTagline">{{ siteMeta.tagline }}</p>
                </div>

                <div :class="styles.footerColumnsWrap">
                    <div
                        v-for="column in siteMeta.footerColumns"
                        :key="column.title"
                        :class="styles.footerCol"
                    >
                        <p :class="styles.footerColTitle">
                            {{ t(column.title) }}
                        </p>
                        <ul :class="styles.footerLinkList">
                            <li v-for="link in column.links" :key="link.href">
                                <Link
                                    :href="link.href"
                                    :class="styles.footerLink"
                                >
                                    {{ t(link.title) }}
                                </Link>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <div :class="styles.footerBottom">
                <span>{{ siteMeta.copyright }}</span>
                <Badge variant="outline">{{ t('Public CMS') }}</Badge>
            </div>
        </div>
    </footer>
</template>
