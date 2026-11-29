<?php

namespace App\Http\Controllers\Api\v1\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\v1\User\UpdateSettingsRequest;
use App\Http\Resources\CompanyProfileResource;
use App\Models\User\User;
use App\Services\CompanyProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function __construct(
        private readonly CompanyProfileService $companyProfileService,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        assert($user instanceof User);

        $profile = $this->companyProfileService->getForUser($user);

        return CompanyProfileResource::make($profile)
            ->response()
            ->setStatusCode(200);
    }

    public function update(UpdateSettingsRequest $request): JsonResponse
    {
        $user = $request->user();
        assert($user instanceof User);

        $profile = $this->companyProfileService->updateForUser($user, $request->validated());

        return CompanyProfileResource::make($profile)
            ->response()
            ->setStatusCode(200);
    }
}
