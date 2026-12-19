<?php

namespace App\Http\Middleware;

use App\Helpers\IpFingerprintHelper;
use App\Models\System\ApiAccessLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class TrackCmsApiAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $startedAt = microtime(true);
        $response = $next($request);

        try {
            if (Schema::hasTable('api_access_logs')) {
                $durationMs = (int) max(0, round((microtime(true) - $startedAt) * 1000));
                $isPlatformContentRequest = $request->routeIs('api.v1.public.pages.*');
                $isPlatformManagementRequest = $request->routeIs('api.v1.system.api-platforms.*');
                $apiPlatformId = $request->attributes->get('api_platform_id');

                ApiAccessLog::query()->create([
                    'scope' => match (true) {
                        $isPlatformContentRequest => 'platform_content',
                        $isPlatformManagementRequest => 'platform_management',
                        default => 'cms',
                    },
                    'method' => Str::upper($request->method()),
                    'path' => '/'.ltrim($request->path(), '/'),
                    'route_name' => $request->route()?->getName(),
                    'status_code' => $response->getStatusCode(),
                    'duration_ms' => $durationMs,
                    'user_id' => $request->user()?->id,
                    'api_platform_id' => is_numeric($apiPlatformId) ? (int) $apiPlatformId : null,
                    'ip_address' => $isPlatformContentRequest ? null : IpFingerprintHelper::maskIp(IpFingerprintHelper::resolveIp($request)),
                    'occurred_at' => now(),
                ]);
            }
        } catch (\Throwable) {
        }

        return $response;
    }
}
