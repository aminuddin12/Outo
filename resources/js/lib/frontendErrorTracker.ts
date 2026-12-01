let initialized = false;
let reportedCount = 0;

export function reportFrontendError(payload: {
    level?: 'error' | 'warning' | 'info' | 'critical';
    category: string;
    message: string;
    stack_trace?: string;
    context?: Record<string, unknown>;
}): void {
    if (typeof window === 'undefined' || reportedCount >= 10) {
        return;
    }

    reportedCount += 1;

    void fetch('/api/v1/analitics/frontend-errors', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
        },
        body: JSON.stringify({
            level: payload.level ?? 'error',
            category: payload.category,
            message: payload.message.slice(0, 1900),
            url: window.location.href,
            route_name: window.location.pathname,
            stack_trace: payload.stack_trace?.slice(0, 8000),
            context: payload.context,
        }),
        keepalive: true,
    }).catch(() => {});
}

export function initializeFrontendErrorTracker(): void {
    if (typeof window === 'undefined' || initialized) {
        return;
    }

    initialized = true;

    window.addEventListener('error', (event: ErrorEvent) => {
        reportFrontendError({
            level: 'error',
            category: 'js_error',
            message: event.message || 'Unhandled window error',
            stack_trace:
                event.error instanceof Error ? event.error.stack : undefined,
            context: {
                filename: event.filename,
                lineno: event.lineno,
                colno: event.colno,
            },
        });
    });

    window.addEventListener(
        'unhandledrejection',
        (event: PromiseRejectionEvent) => {
            const reason = event.reason;
            const message =
                reason instanceof Error
                    ? reason.message
                    : typeof reason === 'string'
                      ? reason
                      : 'Unhandled promise rejection';

            reportFrontendError({
                level: 'error',
                category: 'unhandled_rejection',
                message,
                stack_trace: reason instanceof Error ? reason.stack : undefined,
            });
        },
    );
}
