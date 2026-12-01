<?php

namespace App\Http\Controllers\Analitics;

use App\Http\Controllers\Controller;
use App\Http\Resources\Analitics\AnaliticsSectionResource;
use App\Services\Analitics\AnaliticsQueryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AnaliticsController extends Controller
{
    public function __construct(
        private readonly AnaliticsQueryService $analiticsQueryService,
    ) {}

    public function show(Request $request, string $section): Response
    {
        $user = $request->user();
        abort_if($user === null, 403);

        if ($section === 'system-reports') {
            abort_unless(
                Gate::forUser($user)->allows('system.activity') || $user->hasAnyRole(['superadmin', 'admin']),
                403,
            );
        } else {
            abort_unless(
                Gate::forUser($user)->allows('analytics.view') || $user->hasAnyRole(['superadmin', 'admin', 'marketing']),
                403,
            );
        }

        $payload = $this->analiticsQueryService->buildModule($section, $request);

        if ($payload === null) {
            abort(404);
        }

        return Inertia::render('analitics/main', [
            'section' => AnaliticsSectionResource::make($payload['section'])->resolve($request),
            'kpis' => $payload['kpis'],
            'overviewData' => $payload['overviewData'],
            'cmsReports' => $payload['cmsReports'],
            'systemReports' => $payload['systemReports'],
            'trackingRecords' => $payload['trackingRecords'],
        ]);
    }
}
