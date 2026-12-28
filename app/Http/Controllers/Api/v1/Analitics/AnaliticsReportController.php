<?php

namespace App\Http\Controllers\Api\v1\Analitics;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\Analitics\AnaliticsQueryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AnaliticsReportController extends Controller
{
    public function __construct(
        private readonly AnaliticsQueryService $analiticsQueryService,
    ) {}

    public function overview(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless(
            $user !== null && (Gate::forUser($user)->allows('analytics.view') || $user->hasAnyRole(['superadmin', 'admin', 'marketing'])),
            403,
        );

        return ApiResponse::success(
            $this->analiticsQueryService->buildOverviewPayload($request->only(['from_date', 'to_date'])),
        );
    }

    public function cmsReports(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless(
            $user !== null && (Gate::forUser($user)->allows('analytics.view') || $user->hasAnyRole(['superadmin', 'admin', 'marketing'])),
            403,
        );

        return ApiResponse::success(
            $this->analiticsQueryService->buildCmsReportsPayload($request->only(['from_date', 'to_date', 'slug'])),
        );
    }

    public function systemReports(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless(
            $user !== null && (Gate::forUser($user)->allows('system.activity') || $user->hasAnyRole(['superadmin', 'admin'])),
            403,
        );

        return ApiResponse::success(
            $this->analiticsQueryService->buildSystemReportsPayload($request->only(['from_date', 'to_date'])),
        );
    }

    public function trackingRecords(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless(
            $user !== null && (Gate::forUser($user)->allows('analytics.view') || $user->hasAnyRole(['superadmin', 'admin', 'marketing'])),
            403,
        );

        return ApiResponse::success(
            $this->analiticsQueryService->buildTrackingRecordsPayload(
                $request->only(['from_date', 'to_date', 'continent', 'country', 'region', 'city', 'district', 'village', 'geo_source']),
            ),
        );
    }
}
