<?php

use App\Exceptions\SecurityBlockedException;
use App\Helpers\IpFingerprintHelper;
use App\Http\Middleware\EnsureValidApiPlatformAccess;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\ResolveLocalization;
use App\Models\System\SystemErrorLog;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: [
            __DIR__.'/../routes/analitics.php',
            __DIR__.'/../routes/cms.php',
            __DIR__.'/../routes/main.php',
            __DIR__.'/../routes/settings.php',
            __DIR__.'/../routes/web.php',
        ],
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'api.platform' => EnsureValidApiPlatformAccess::class,
        ]);

        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            ResolveLocalization::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->api(prepend: [
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            StartSession::class,
        ]);

        $middleware->api(append: [
            ResolveLocalization::class,
        ]);

        $middleware->redirectGuestsTo(fn (Request $request): ?string => ($request->is('api/*') || $request->expectsJson())
            ? null
            : (Route::has('login') ? route('login') : '/login'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->report(function (Throwable $exception): void {
            if (
                $exception instanceof ValidationException
                || $exception instanceof AuthenticationException
                || $exception instanceof AuthorizationException
                || $exception instanceof SecurityBlockedException
                || ($exception instanceof HttpExceptionInterface && $exception->getStatusCode() < 500)
            ) {
                return;
            }

            try {
                if (! Schema::hasTable('system_error_logs')) {
                    return;
                }

                $request = request();

                SystemErrorLog::query()->create([
                    'source' => 'backend',
                    'level' => 'error',
                    'category' => class_basename($exception),
                    'message' => Str::limit($exception->getMessage() ?: class_basename($exception), 2000, ''),
                    'url' => Str::limit($request->fullUrl(), 512, ''),
                    'route_name' => $request->route()?->getName(),
                    'stack_trace' => Str::limit($exception->getTraceAsString(), 8000, ''),
                    'user_id' => $request->user()?->id,
                    'ip_address' => IpFingerprintHelper::resolveIp($request),
                    'user_agent' => IpFingerprintHelper::userAgentSignature($request) ?: null,
                    'context' => [
                        'file' => $exception->getFile(),
                        'line' => $exception->getLine(),
                    ],
                    'occurred_at' => now(),
                ]);
            } catch (Throwable) {
            }
        });

        $exceptions->render(function (SecurityBlockedException $exception, Request $request) {
            $headers = [];

            if ($exception->retryAfterSeconds !== null) {
                $headers['Retry-After'] = (string) $exception->retryAfterSeconds;
            }

            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => $exception->getMessage(),
                    'reason' => $exception->reason,
                ], $exception->statusCode, $headers);
            }

            return response($exception->getMessage(), $exception->statusCode, $headers);
        });
    })->create();
