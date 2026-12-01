import { usePage } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import type { Ref } from 'vue';

export type GeoPermissionState =
    | 'prompt'
    | 'granted'
    | 'denied'
    | 'unsupported';

export type LiveCoordinates = {
    latitude: number;
    longitude: number;
    accuracy: number;
    geoSource?: 'browser_gps';
    updatedAt?: number;
};

export type TelemetryEventType =
    | 'page_view'
    | 'scroll'
    | 'click'
    | 'search'
    | 'navigation'
    | 'refresh'
    | 'inspect_element'
    | 'console_input'
    | 'location_granted'
    | 'location_denied'
    | 'user_activity'
    | 'auth_login'
    | 'auth_register'
    | 'idle_flush'
    | 'tab_hidden';

type TelemetryRuntimeConfig = {
    enabled?: boolean;
    batching_enabled?: boolean;
    flush_interval_seconds?: number;
    idle_timeout_seconds?: number;
};

type TelemetryPayload = {
    slug: string;
    event_type: TelemetryEventType;
    scroll_depth?: number;
    target_label?: string;
    from_slug?: string;
    to_slug?: string;
    search_query?: string;
    duration_ms?: number;
    device_type: 'desktop' | 'mobile' | 'tablet';
    locale: string;
    timezone: string;
    screen_resolution: string;
    session_id: string;
    latitude?: number;
    longitude?: number;
    accuracy_meters?: number;
    geo_permission?: 'granted' | 'denied' | 'prompt';
    geo_source?: string;
    metadata?: Record<string, unknown>;
    occurred_at: string;
};

const SESSION_ID_KEY = 'outo_telemetry_sid';
const GEO_CACHE_KEY = 'outo_telemetry_gps_v3';
const QUEUE_STORAGE_KEY = 'outo_telemetry_queue_v1';
const LAST_FLUSH_KEY = 'outo_telemetry_last_flush_v1';
const CONSOLE_HOOK_KEY = '__outoTelemetryConsoleAttached';
const GEO_REFRESH_INTERVAL_MS = 120000;
const MAX_QUEUED_EVENTS = 150;

const getSessionId = (): string => {
    if (typeof window === 'undefined') {
        return 'ssr';
    }

    const existing = window.sessionStorage.getItem(SESSION_ID_KEY);
    if (existing) {
        return existing;
    }

    const generated =
        typeof crypto !== 'undefined' && crypto.randomUUID
            ? crypto.randomUUID()
            : `sid-${Date.now()}-${Math.random().toString(36).slice(2, 8)}`;
    window.sessionStorage.setItem(SESSION_ID_KEY, generated);

    return generated;
};

const detectDeviceType = (): 'desktop' | 'mobile' | 'tablet' => {
    if (typeof window === 'undefined') {
        return 'desktop';
    }

    const width = window.innerWidth;
    if (width < 768) {
        return 'mobile';
    }
    if (width < 1024) {
        return 'tablet';
    }

    return 'desktop';
};

const readCachedGeo = (): LiveCoordinates | null => {
    if (typeof window === 'undefined') {
        return null;
    }

    try {
        const raw = window.sessionStorage.getItem(GEO_CACHE_KEY);
        if (!raw) {
            return null;
        }
        const parsed = JSON.parse(raw) as Partial<LiveCoordinates>;
        if (
            typeof parsed.latitude === 'number' &&
            typeof parsed.longitude === 'number' &&
            parsed.geoSource === 'browser_gps'
        ) {
            return {
                latitude: parsed.latitude,
                longitude: parsed.longitude,
                accuracy:
                    typeof parsed.accuracy === 'number' ? parsed.accuracy : 0,
                geoSource: 'browser_gps',
                updatedAt: parsed.updatedAt ?? 0,
            };
        }
    } catch {
        return null;
    }

    return null;
};

const readStoredQueue = (): TelemetryPayload[] => {
    if (typeof window === 'undefined') {
        return [];
    }

    try {
        const raw = window.localStorage.getItem(QUEUE_STORAGE_KEY);
        if (!raw) {
            return [];
        }
        const parsed = JSON.parse(raw) as unknown;

        return Array.isArray(parsed) ? (parsed as TelemetryPayload[]) : [];
    } catch {
        return [];
    }
};

const writeStoredQueue = (items: TelemetryPayload[]): void => {
    if (typeof window === 'undefined') {
        return;
    }

    try {
        if (items.length === 0) {
            window.localStorage.removeItem(QUEUE_STORAGE_KEY);

            return;
        }
        window.localStorage.setItem(
            QUEUE_STORAGE_KEY,
            JSON.stringify(items.slice(-MAX_QUEUED_EVENTS)),
        );
    } catch {
        return;
    }
};

const safePreviewArgs = (args: unknown[]): string => {
    try {
        return args
            .slice(0, 3)
            .map((arg) => {
                if (typeof arg === 'string') {
                    return arg;
                }
                if (typeof arg === 'number' || typeof arg === 'boolean') {
                    return String(arg);
                }

                return JSON.stringify(arg);
            })
            .join(' ')
            .slice(0, 180);
    } catch {
        return '[object]';
    }
};

export function usePublicTelemetry(
    slugRef: Ref<string>,
    localeRef: Ref<string>,
) {
    let pageRef: ReturnType<typeof usePage> | null = null;
    try {
        pageRef = usePage();
    } catch {
        pageRef = null;
    }

    const resolveConfig = (): Required<TelemetryRuntimeConfig> => {
        const raw =
            (
                pageRef?.props as {
                    telemetry?: TelemetryRuntimeConfig;
                } | null
            )?.telemetry ?? {};

        return {
            enabled: raw.enabled ?? true,
            batching_enabled: raw.batching_enabled ?? true,
            flush_interval_seconds: Math.max(
                15,
                Number(raw.flush_interval_seconds ?? 300),
            ),
            idle_timeout_seconds: Math.max(
                10,
                Number(raw.idle_timeout_seconds ?? 60),
            ),
        };
    };

    let enteredAt = Date.now();
    let maxScrollReported = 0;
    let isInternalLog = false;
    let devtoolsPreviouslyOpen = false;
    let lastConsoleReportAt = 0;
    let watchId: number | null = null;
    let watchStopTimer: number | null = null;
    let flushIntervalTimer: number | null = null;
    let idleTimer: number | null = null;
    let isFlushing = false;
    let bestAccuracyReported = Number.POSITIVE_INFINITY;
    let hasSentDeniedSignal = false;
    let waitingGestureRetry = false;

    const geoPermission = ref<GeoPermissionState>('prompt');
    const liveCoords = ref<LiveCoordinates | null>(readCachedGeo());
    const queuedCount = ref<number>(readStoredQueue().length);

    const flushQueue = async (useBeacon = false): Promise<void> => {
        if (typeof window === 'undefined' || isFlushing) {
            return;
        }

        const queue = readStoredQueue();
        if (queue.length === 0) {
            return;
        }

        const batchToSend = queue.slice(0, 100);
        const remaining = queue.slice(100);
        const serialized = JSON.stringify({ events: batchToSend });

        writeStoredQueue(remaining);
        queuedCount.value = remaining.length;
        window.localStorage.setItem(LAST_FLUSH_KEY, String(Date.now()));

        if (useBeacon && navigator.sendBeacon) {
            const blob = new Blob([serialized], {
                type: 'application/json',
            });
            const accepted = navigator.sendBeacon(
                '/api/v1/public/telemetry/batch',
                blob,
            );
            if (!accepted) {
                isInternalLog = true;
                void fetch('/api/v1/public/telemetry/batch', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                    },
                    body: serialized,
                    keepalive: true,
                })
                    .catch(() => {})
                    .finally(() => {
                        isInternalLog = false;
                    });
            }

            return;
        }

        isFlushing = true;
        isInternalLog = true;
        try {
            const response = await fetch('/api/v1/public/telemetry/batch', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                },
                body: serialized,
                keepalive: true,
            });

            if (!response.ok) {
                const current = readStoredQueue();
                writeStoredQueue([...batchToSend, ...current]);
                queuedCount.value = readStoredQueue().length;
            }
        } catch {
            const current = readStoredQueue();
            writeStoredQueue([...batchToSend, ...current]);
            queuedCount.value = readStoredQueue().length;
        } finally {
            isInternalLog = false;
            isFlushing = false;
        }
    };

    const scheduleIdleFlush = (): void => {
        if (typeof window === 'undefined') {
            return;
        }

        if (idleTimer !== null) {
            window.clearTimeout(idleTimer);
            idleTimer = null;
        }

        const cfg = resolveConfig();
        if (!cfg.enabled || !cfg.batching_enabled) {
            return;
        }

        idleTimer = window.setTimeout(() => {
            if (readStoredQueue().length > 0) {
                void flushQueue(false);
            }
        }, cfg.idle_timeout_seconds * 1000);
    };

    const sendEvent = (
        payload: Omit<
            TelemetryPayload,
            | 'device_type'
            | 'locale'
            | 'timezone'
            | 'screen_resolution'
            | 'session_id'
            | 'occurred_at'
        >,
        forceImmediate = false,
    ): void => {
        if (typeof window === 'undefined') {
            return;
        }

        const cfg = resolveConfig();
        if (!cfg.enabled) {
            return;
        }

        const effectivePermission: 'granted' | 'denied' | 'prompt' =
            geoPermission.value === 'granted'
                ? 'granted'
                : geoPermission.value === 'denied'
                  ? 'denied'
                  : 'prompt';

        const body: TelemetryPayload = {
            ...payload,
            device_type: detectDeviceType(),
            locale: localeRef.value || 'en',
            timezone: Intl.DateTimeFormat().resolvedOptions().timeZone || 'UTC',
            screen_resolution: `${window.screen.width}x${window.screen.height}`,
            session_id: getSessionId(),
            geo_permission: payload.geo_permission ?? effectivePermission,
            geo_source: payload.geo_source ?? liveCoords.value?.geoSource,
            latitude: payload.latitude ?? liveCoords.value?.latitude,
            longitude: payload.longitude ?? liveCoords.value?.longitude,
            accuracy_meters:
                payload.accuracy_meters ??
                (liveCoords.value
                    ? Math.round(liveCoords.value.accuracy)
                    : undefined),
            occurred_at: new Date().toISOString(),
        };

        const queue = readStoredQueue();
        queue.push(body);
        writeStoredQueue(queue);
        queuedCount.value = readStoredQueue().length;

        if (!cfg.batching_enabled || forceImmediate || queue.length >= 50) {
            void flushQueue(forceImmediate);

            return;
        }

        scheduleIdleFlush();
    };

    const clearWatchRefinement = (): void => {
        if (typeof window === 'undefined') {
            return;
        }

        if (watchId !== null && 'geolocation' in navigator) {
            navigator.geolocation.clearWatch(watchId);
            watchId = null;
        }

        if (watchStopTimer !== null) {
            window.clearTimeout(watchStopTimer);
            watchStopTimer = null;
        }
    };

    const recordBrowserPosition = (position: GeolocationPosition): void => {
        const accuracy = Math.round(position.coords.accuracy || 0);
        const lat = Number(position.coords.latitude.toFixed(6));
        const lng = Number(position.coords.longitude.toFixed(6));

        const coords: LiveCoordinates = {
            latitude: lat,
            longitude: lng,
            accuracy,
            geoSource: 'browser_gps',
            updatedAt: Date.now(),
        };

        geoPermission.value = 'granted';
        waitingGestureRetry = false;

        const isFirstFix = bestAccuracyReported === Number.POSITIVE_INFINITY;
        const isMeaningfulImprovement = accuracy < bestAccuracyReported - 10;

        if (!isFirstFix && !isMeaningfulImprovement) {
            return;
        }

        bestAccuracyReported = accuracy;
        liveCoords.value = coords;
        window.sessionStorage.setItem(GEO_CACHE_KEY, JSON.stringify(coords));

        sendEvent({
            slug: slugRef.value,
            event_type: 'location_granted',
            target_label: `gps_accuracy_${accuracy}m`,
            latitude: coords.latitude,
            longitude: coords.longitude,
            accuracy_meters: accuracy,
            geo_permission: 'granted',
            geo_source: 'browser_gps',
            duration_ms: Math.max(0, Date.now() - enteredAt),
            metadata: {
                altitude: position.coords.altitude,
                heading: position.coords.heading,
                speed: position.coords.speed,
                provider: 'navigator_geolocation',
            },
        });

        if (accuracy <= 25) {
            clearWatchRefinement();
        }
    };

    const startAccuracyRefinementWatch = (): void => {
        if (
            typeof window === 'undefined' ||
            !('geolocation' in navigator) ||
            watchId !== null
        ) {
            return;
        }

        watchId = navigator.geolocation.watchPosition(
            (position) => {
                recordBrowserPosition(position);
            },
            () => {
                clearWatchRefinement();
            },
            {
                enableHighAccuracy: true,
                timeout: 10000,
                maximumAge: 0,
            },
        );

        watchStopTimer = window.setTimeout(() => {
            clearWatchRefinement();
        }, 8000);
    };

    const requestNativeLocation = (): void => {
        if (typeof window === 'undefined' || !('geolocation' in navigator)) {
            geoPermission.value = 'unsupported';

            return;
        }

        navigator.geolocation.getCurrentPosition(
            (position) => {
                recordBrowserPosition(position);
                if (Math.round(position.coords.accuracy || 0) > 25) {
                    startAccuracyRefinementWatch();
                }
            },
            (err) => {
                if (err.code === err.PERMISSION_DENIED) {
                    geoPermission.value = 'denied';
                    waitingGestureRetry = false;
                    if (!hasSentDeniedSignal) {
                        hasSentDeniedSignal = true;
                        sendEvent({
                            slug: slugRef.value,
                            event_type: 'location_denied',
                            target_label: !window.isSecureContext
                                ? 'insecure_http_origin'
                                : err.message || 'permission_denied',
                            geo_permission: 'denied',
                            duration_ms: Math.max(0, Date.now() - enteredAt),
                        });
                    }
                }
            },
            {
                enableHighAccuracy: true,
                timeout: 15000,
                maximumAge: 0,
            },
        );
    };

    const handleFirstUserGesture = (): void => {
        scheduleIdleFlush();
        if (!waitingGestureRetry || geoPermission.value !== 'prompt') {
            return;
        }

        waitingGestureRetry = false;
        requestNativeLocation();
    };

    const checkGeoPermissionStatus = async (): Promise<void> => {
        if (typeof window === 'undefined' || !('geolocation' in navigator)) {
            geoPermission.value = 'unsupported';

            return;
        }

        const cached = liveCoords.value;
        if (
            cached &&
            cached.updatedAt &&
            Date.now() - cached.updatedAt < GEO_REFRESH_INTERVAL_MS &&
            cached.accuracy <= 50
        ) {
            geoPermission.value = 'granted';
            bestAccuracyReported = cached.accuracy;

            return;
        }

        try {
            if (navigator.permissions?.query) {
                const status = await navigator.permissions.query({
                    name: 'geolocation',
                });

                if (status.state === 'denied') {
                    geoPermission.value = 'denied';

                    return;
                }

                if (status.state === 'prompt') {
                    geoPermission.value = 'prompt';
                    waitingGestureRetry = true;
                    requestNativeLocation();

                    return;
                }

                if (status.state === 'granted') {
                    geoPermission.value = 'granted';
                    requestNativeLocation();

                    return;
                }
            }
        } catch {
            geoPermission.value = 'prompt';
        }

        waitingGestureRetry = true;
        requestNativeLocation();
    };

    const detectNavigationReload = (): void => {
        if (typeof window === 'undefined' || !window.performance) {
            return;
        }

        const entries = window.performance.getEntriesByType(
            'navigation',
        ) as PerformanceNavigationTiming[];
        const navEntry = entries[0];

        if (navEntry && navEntry.type === 'reload') {
            sendEvent({
                slug: slugRef.value,
                event_type: 'refresh',
                target_label: 'navigation_reload',
                duration_ms: Math.round(navEntry.duration || 0),
                metadata: {
                    navigation_type: navEntry.type,
                    redirect_count: navEntry.redirectCount,
                },
            });
        }
    };

    const handleScroll = (): void => {
        scheduleIdleFlush();
        const docHeight =
            document.documentElement.scrollHeight - window.innerHeight;
        const depth =
            docHeight > 0
                ? Math.min(
                      100,
                      Math.max(
                          0,
                          Math.round((window.scrollY / docHeight) * 100),
                      ),
                  )
                : 100;

        const milestone =
            depth >= 90
                ? 100
                : depth >= 75
                  ? 75
                  : depth >= 50
                    ? 50
                    : depth >= 25
                      ? 25
                      : 0;

        if (milestone > maxScrollReported) {
            maxScrollReported = milestone;
            sendEvent({
                slug: slugRef.value,
                event_type: 'scroll',
                scroll_depth: milestone,
                duration_ms: Math.max(0, Date.now() - enteredAt),
            });
        }
    };

    const handleClick = (event: MouseEvent): void => {
        scheduleIdleFlush();
        const target = event.target as HTMLElement | null;
        if (!target) {
            return;
        }

        const clickable = target.closest('a, button') as HTMLElement | null;
        if (!clickable) {
            return;
        }

        const label = (
            clickable.getAttribute('aria-label') ||
            clickable.textContent ||
            clickable.getAttribute('href') ||
            'interaction'
        )
            .trim()
            .slice(0, 120);

        const href = clickable.getAttribute('href');
        if (href && href.startsWith('/') && !href.startsWith('//')) {
            sendEvent({
                slug: slugRef.value,
                event_type: 'navigation',
                from_slug: slugRef.value,
                to_slug: href.replace(/^\//, '') || 'home',
                target_label: label,
                duration_ms: Math.max(0, Date.now() - enteredAt),
            });

            return;
        }

        sendEvent({
            slug: slugRef.value,
            event_type: 'click',
            target_label: label,
            duration_ms: Math.max(0, Date.now() - enteredAt),
        });
    };

    const handleContextMenu = (event: MouseEvent): void => {
        scheduleIdleFlush();
        const target = event.target as HTMLElement | null;
        const tag = target?.tagName?.toLowerCase() || 'document';
        const idAttr = target?.id ? `#${target.id}` : '';
        const textSnippet = (target?.textContent || '').trim().slice(0, 60);

        sendEvent({
            slug: slugRef.value,
            event_type: 'inspect_element',
            target_label: `context_menu:${tag}${idAttr}`,
            duration_ms: Math.max(0, Date.now() - enteredAt),
            metadata: {
                trigger: 'context_menu',
                tag,
                id: target?.id || null,
                text_preview: textSnippet,
                x: event.clientX,
                y: event.clientY,
            },
        });
    };

    const handleKeydown = (event: KeyboardEvent): void => {
        scheduleIdleFlush();
        const key = event.key.toLowerCase();
        const hasMod = event.ctrlKey || event.metaKey;

        if (event.key === 'F5' || (hasMod && key === 'r')) {
            sendEvent(
                {
                    slug: slugRef.value,
                    event_type: 'refresh',
                    target_label:
                        event.key === 'F5'
                            ? 'shortcut_f5'
                            : event.shiftKey
                              ? 'shortcut_hard_reload'
                              : 'shortcut_reload',
                    duration_ms: Math.max(0, Date.now() - enteredAt),
                    metadata: {
                        trigger: 'keyboard_shortcut',
                        key: event.key,
                    },
                },
                true,
            );

            return;
        }

        if (event.key === 'F12') {
            sendEvent({
                slug: slugRef.value,
                event_type: 'inspect_element',
                target_label: 'shortcut_f12',
                duration_ms: Math.max(0, Date.now() - enteredAt),
                metadata: { trigger: 'keyboard_shortcut', key: 'F12' },
            });

            return;
        }

        if (
            (hasMod && event.shiftKey && (key === 'i' || key === 'c')) ||
            (event.metaKey && event.altKey && (key === 'i' || key === 'c')) ||
            (hasMod && key === 'u')
        ) {
            sendEvent({
                slug: slugRef.value,
                event_type: 'inspect_element',
                target_label: `shortcut_inspect_${key}`,
                duration_ms: Math.max(0, Date.now() - enteredAt),
                metadata: {
                    trigger: 'keyboard_shortcut',
                    key: event.key,
                    shift: event.shiftKey,
                    alt: event.altKey,
                },
            });

            return;
        }

        if (
            (hasMod && event.shiftKey && key === 'j') ||
            (event.metaKey && event.altKey && key === 'j')
        ) {
            sendEvent({
                slug: slugRef.value,
                event_type: 'console_input',
                target_label: 'devtools_console_opened',
                duration_ms: Math.max(0, Date.now() - enteredAt),
                metadata: {
                    trigger: 'keyboard_shortcut',
                    key: event.key,
                },
            });
        }
    };

    const handleResize = (): void => {
        const widthDiff = window.outerWidth - window.innerWidth;
        const heightDiff = window.outerHeight - window.innerHeight;
        const isDockedOpen = widthDiff > 170 || heightDiff > 170;

        if (isDockedOpen && !devtoolsPreviouslyOpen) {
            devtoolsPreviouslyOpen = true;
            sendEvent({
                slug: slugRef.value,
                event_type: 'inspect_element',
                target_label: 'devtools_docked',
                duration_ms: Math.max(0, Date.now() - enteredAt),
                metadata: {
                    trigger: 'viewport_delta',
                    width_diff: widthDiff,
                    height_diff: heightDiff,
                },
            });
        } else if (!isDockedOpen) {
            devtoolsPreviouslyOpen = false;
        }
    };

    const handleVisibilityChange = (): void => {
        if (document.visibilityState === 'hidden') {
            sendEvent(
                {
                    slug: slugRef.value,
                    event_type: 'tab_hidden',
                    target_label: 'visibility_hidden',
                    scroll_depth: maxScrollReported,
                    duration_ms: Math.max(0, Date.now() - enteredAt),
                },
                true,
            );
        } else {
            scheduleIdleFlush();
        }
    };

    const handlePageHide = (): void => {
        void flushQueue(true);
    };

    const originalConsole: Partial<
        Record<
            'log' | 'warn' | 'error' | 'info' | 'debug',
            (...args: unknown[]) => void
        >
    > = {};

    const attachConsoleObserver = (): void => {
        if (typeof window === 'undefined') {
            return;
        }

        const win = window as unknown as Record<string, unknown>;
        if (win[CONSOLE_HOOK_KEY]) {
            return;
        }
        win[CONSOLE_HOOK_KEY] = true;

        const methods: Array<'log' | 'warn' | 'error' | 'info' | 'debug'> = [
            'log',
            'warn',
            'error',
            'info',
            'debug',
        ];

        methods.forEach((method) => {
            const orig = console[method].bind(console);
            originalConsole[method] = orig;

            console[method] = (...args: unknown[]): void => {
                Reflect.apply(orig, console, args);

                if (isInternalLog) {
                    return;
                }

                const stack = new Error().stack || '';
                const isFromDevtoolsConsole =
                    stack.includes('<anonymous>') ||
                    /VM\d+/.test(stack) ||
                    stack.includes('debugger eval code') ||
                    stack.includes('eval at ');

                if (!isFromDevtoolsConsole) {
                    return;
                }

                const now = Date.now();
                if (now - lastConsoleReportAt < 500) {
                    return;
                }
                lastConsoleReportAt = now;

                const preview = safePreviewArgs(args);
                sendEvent({
                    slug: slugRef.value,
                    event_type: 'console_input',
                    target_label: `${method}: ${preview || 'evaluated'}`.slice(
                        0,
                        200,
                    ),
                    duration_ms: Math.max(0, now - enteredAt),
                    metadata: {
                        method,
                        preview,
                    },
                });
            };
        });
    };

    const detachConsoleObserver = (): void => {
        if (typeof window === 'undefined') {
            return;
        }

        const win = window as unknown as Record<string, unknown>;
        delete win[CONSOLE_HOOK_KEY];

        (
            Object.keys(originalConsole) as Array<keyof typeof originalConsole>
        ).forEach((method) => {
            const orig = originalConsole[method];
            if (orig) {
                console[method] = orig;
            }
        });
    };

    watch(slugRef, (nextSlug, prevSlug) => {
        if (prevSlug && prevSlug !== nextSlug) {
            sendEvent({
                slug: prevSlug,
                event_type: 'navigation',
                from_slug: prevSlug,
                to_slug: nextSlug,
                duration_ms: Math.max(0, Date.now() - enteredAt),
            });
            enteredAt = Date.now();
            maxScrollReported = 0;
        }
    });

    onMounted(() => {
        enteredAt = Date.now();
        detectNavigationReload();
        void checkGeoPermissionStatus();
        attachConsoleObserver();

        const isAuthenticated = Boolean(
            (pageRef?.props as { auth?: { user?: unknown } } | null)?.auth
                ?.user,
        );
        sendEvent({
            slug: slugRef.value,
            event_type: isAuthenticated ? 'user_activity' : 'page_view',
            target_label: isAuthenticated
                ? `auth_view:/${slugRef.value}`
                : `public_view:/${slugRef.value}`,
            duration_ms: 0,
        });

        const cfg = resolveConfig();
        const lastFlushRaw = Number(
            window.localStorage.getItem(LAST_FLUSH_KEY) || '0',
        );
        if (
            readStoredQueue().length > 0 &&
            Date.now() - lastFlushRaw >= cfg.flush_interval_seconds * 1000
        ) {
            void flushQueue(false);
        }

        flushIntervalTimer = window.setInterval(() => {
            if (readStoredQueue().length > 0) {
                void flushQueue(false);
            }
        }, cfg.flush_interval_seconds * 1000);

        scheduleIdleFlush();

        window.addEventListener('scroll', handleScroll, { passive: true });
        window.addEventListener('resize', handleResize, { passive: true });
        window.addEventListener('pagehide', handlePageHide, { passive: true });
        window.addEventListener('beforeunload', handlePageHide, {
            passive: true,
        });
        document.addEventListener('visibilitychange', handleVisibilityChange);
        document.addEventListener('click', handleClick, { passive: true });
        document.addEventListener('pointerdown', handleFirstUserGesture, {
            passive: true,
        });
        document.addEventListener('keydown', handleKeydown, { passive: true });
        document.addEventListener('contextmenu', handleContextMenu, {
            passive: true,
        });
        document.addEventListener('mousemove', scheduleIdleFlush, {
            passive: true,
        });
    });

    onBeforeUnmount(() => {
        clearWatchRefinement();
        if (flushIntervalTimer !== null) {
            window.clearInterval(flushIntervalTimer);
            flushIntervalTimer = null;
        }
        if (idleTimer !== null) {
            window.clearTimeout(idleTimer);
            idleTimer = null;
        }
        window.removeEventListener('scroll', handleScroll);
        window.removeEventListener('resize', handleResize);
        window.removeEventListener('pagehide', handlePageHide);
        window.removeEventListener('beforeunload', handlePageHide);
        document.removeEventListener(
            'visibilitychange',
            handleVisibilityChange,
        );
        document.removeEventListener('click', handleClick);
        document.removeEventListener('pointerdown', handleFirstUserGesture);
        document.removeEventListener('keydown', handleKeydown);
        document.removeEventListener('contextmenu', handleContextMenu);
        document.removeEventListener('mousemove', scheduleIdleFlush);
        detachConsoleObserver();

        sendEvent(
            {
                slug: slugRef.value,
                event_type: 'scroll',
                scroll_depth: Math.max(maxScrollReported, 10),
                duration_ms: Math.max(0, Date.now() - enteredAt),
            },
            true,
        );
    });

    return {
        geoPermission,
        liveCoords,
        queuedCount,
        requestNativeLocation,
        flushQueue,
    };
}
