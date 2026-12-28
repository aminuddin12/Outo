<?php

namespace App\Http\Controllers\Api\v1\System;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\v1\System\BlockIpRequest;
use App\Http\Requests\Api\v1\System\UpdateSecuritySettingsRequest;
use App\Http\Resources\BlockedIpResource;
use App\Http\Resources\PublicVisitLogResource;
use App\Http\Resources\SecuritySettingsResource;
use App\Http\Responses\ApiResponse;
use App\Models\System\BlockedIp;
use App\Models\System\PublicVisitLog;
use App\Services\Cms\PublicPageManagerService;
use App\Settings\SecuritySettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class SecurityController extends Controller
{
    public function __construct(
        private readonly SecuritySettings $securitySettings,
        private readonly PublicPageManagerService $managerService,
    ) {}

    public function settings(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('system.security') || $request->user()?->hasRole('admin'), 403);

        return SecuritySettingsResource::make($this->securitySettings)->response();
    }

    public function updateSettings(UpdateSecuritySettingsRequest $request): JsonResponse
    {
        $updated = $this->managerService->updateSecuritySettings(
            $request->validated(),
            $request->user()?->id,
        );

        return SecuritySettingsResource::make($updated)->response();
    }

    public function blockedIps(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()?->can('system.security') || $request->user()?->hasRole('admin'), 403);

        $ips = QueryBuilder::for(BlockedIp::class)
            ->allowedFilters(
                AllowedFilter::partial('ip_address'),
                AllowedFilter::partial('reason'),
                AllowedFilter::exact('is_permanent'),
            )
            ->allowedSorts('id', 'hit_count', 'last_seen_at', 'blocked_until')
            ->defaultSort('-id')
            ->paginate($request->integer('per_page', 15));

        return BlockedIpResource::collection($ips);
    }

    public function blockIp(BlockIpRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $isPermanent = (bool) ($validated['is_permanent'] ?? false);
        $duration = $validated['duration_minutes'] ?? $this->securitySettings->ban_duration_minutes;

        $blockedIp = BlockedIp::query()->updateOrCreate(
            ['ip_address' => $validated['ip_address']],
            [
                'reason' => $validated['reason'],
                'is_permanent' => $isPermanent,
                'blocked_until' => $isPermanent ? null : now()->addMinutes((int) $duration),
                'last_seen_at' => now(),
            ],
        );

        return BlockedIpResource::make($blockedIp)
            ->response()
            ->setStatusCode(201);
    }

    public function unblockIp(Request $request, BlockedIp $blockedIp): JsonResponse
    {
        abort_unless($request->user()?->can('system.security') || $request->user()?->hasRole('admin'), 403);

        $blockedIp->delete();

        return ApiResponse::success(null, 'IP address unblocked.');
    }

    public function visitLogs(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()?->can('system.security') || $request->user()?->hasRole('admin'), 403);

        $logs = QueryBuilder::for(PublicVisitLog::class)
            ->allowedFilters(
                AllowedFilter::exact('page_slug'),
                AllowedFilter::exact('is_bot'),
                AllowedFilter::exact('is_blocked'),
                AllowedFilter::exact('status_code'),
            )
            ->allowedSorts('id', 'risk_score', 'visited_at')
            ->defaultSort('-visited_at')
            ->paginate($request->integer('per_page', 20));

        return PublicVisitLogResource::collection($logs);
    }
}
