<?php

namespace App\Http\Controllers\Api\v1\Analitics;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\v1\Analitics\StoreFrontendErrorRequest;
use App\Services\Analitics\AnaliticsQueryService;
use Illuminate\Http\JsonResponse;

class FrontendErrorController extends Controller
{
    public function __construct(
        private readonly AnaliticsQueryService $analiticsQueryService,
    ) {}

    public function store(StoreFrontendErrorRequest $request): JsonResponse
    {
        $log = $this->analiticsQueryService->recordFrontendError($request->validated(), $request);

        return response()->json([
            'id' => $log->id,
            'recorded' => true,
        ], 201);
    }
}
