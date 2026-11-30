import type { Directive } from 'vue';
import type { Auth } from '@/types/auth';
import type { SharedLocalization } from '@/types/localization';
import type { SharedNavigation } from '@/types/navigation';
import type { PublicSiteMetadata } from '@/types/public';

declare module 'vite/client' {
    interface ImportMetaEnv {
        readonly VITE_APP_NAME: string;
        [key: string]: string | boolean | undefined;
    }

    interface ImportMeta {
        readonly env: ImportMetaEnv;
        readonly glob: <T>(pattern: string) => Record<string, () => Promise<T>>;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            localization: SharedLocalization;
            navigation: SharedNavigation | null;
            site?: PublicSiteMetadata;
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}

declare module 'vue' {
    interface GlobalDirectives {
        vFocus: Directive<HTMLElement, boolean | undefined>;
    }

    interface ComponentCustomProperties {
        $inertia: typeof Router;
        $page: Page;
        $headManager: ReturnType<typeof createHeadManager>;
        $t: (key: string, params?: Record<string, string | number>) => string;
    }
}
