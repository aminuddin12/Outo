<?php

namespace App\Http\Controllers\Api\v1\System;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\v1\System\CreateApiPlatformRequest;
use App\Http\Requests\Api\v1\System\ManageApiPlatformRequest;
use App\Http\Resources\ApiPlatformResource;
use App\Http\Responses\ApiResponse;
use App\Models\System\ApiPlatform;
use App\Services\System\ApiPlatformCredentialService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ApiPlatformController extends Controller
{
    public function __construct(
        private readonly ApiPlatformCredentialService $credentialService,
    ) {}

    public function index(ManageApiPlatformRequest $request): AnonymousResourceCollection
    {
        return ApiPlatformResource::collection(
            ApiPlatform::query()
                ->orderBy('identifier')
                ->paginate(min(max($request->integer('per_page', 25), 1), 100)),
        );
    }

    public function store(CreateApiPlatformRequest $request): JsonResponse
    {
        $actor = $request->user();
        abort_if($actor === null, 403);
        $issued = $this->credentialService->create($request->validated(), $actor);

        return ApiResponse::created(
            [
                'data' => ApiPlatformResource::make($issued->platform)->resolve($request),
                'secret_key' => $issued->secretKey,
                'secret_shown_once' => true,
                'secret_notice' => __('api_platform.secret_shown_once'),
                'environment_variables' => [
                    'OUTO_PUBLIC_KEY' => $issued->platform->public_key,
                    'OUTO_SECRET_KEY' => $issued->secretKey,
                ],
                'content_endpoint_template' => '/api/v1/public/pages/{slug}',
                'credential_headers' => ['X-Public-Key', 'X-Secret-Key'],
            ],
            __('api_platform.secret_shown_once'),
        )->header('Cache-Control', 'no-store, private')->header('Pragma', 'no-cache');
    }

    public function rotate(ManageApiPlatformRequest $request, ApiPlatform $apiPlatform): JsonResponse
    {
        $actor = $request->user();
        abort_if($actor === null, 403);
        $issued = $this->credentialService->rotateSecret($apiPlatform, $actor);

        return ApiResponse::success(
            [
                'data' => ApiPlatformResource::make($issued->platform)->resolve($request),
                'secret_key' => $issued->secretKey,
                'secret_shown_once' => true,
                'secret_notice' => __('api_platform.secret_shown_once'),
                'environment_variables' => [
                    'OUTO_PUBLIC_KEY' => $issued->platform->public_key,
                    'OUTO_SECRET_KEY' => $issued->secretKey,
                ],
                'content_endpoint_template' => '/api/v1/public/pages/{slug}',
                'credential_headers' => ['X-Public-Key', 'X-Secret-Key'],
            ],
            __('api_platform.secret_shown_once'),
        )->header('Cache-Control', 'no-store, private')->header('Pragma', 'no-cache');
    }

    public function destroy(ManageApiPlatformRequest $request, ApiPlatform $apiPlatform): JsonResponse
    {
        $actor = $request->user();
        abort_if($actor === null, 403);
        $platform = $this->credentialService->revoke($apiPlatform, $actor);

        return ApiPlatformResource::make($platform)->response();
    }
}
