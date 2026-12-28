<?php

namespace App\Http\Controllers\Api\v1\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\v1\User\UpdateUserLocaleRequest;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiResponse;
use App\Models\User\User;
use App\Services\System\LocalizationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LocalizationController extends Controller
{
    public function __construct(
        private readonly LocalizationService $localizationService,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        assert($user instanceof User);

        return ApiResponse::success([
            'data' => [
                'preferred_locale' => $user->locale,
                'effective_locale' => $user->locale ?? $this->localizationService->settings()->default_locale,
                'supported_locales' => $this->localizationService->supportedLocalesCatalog(),
            ],
        ]);
    }

    public function update(UpdateUserLocaleRequest $request): JsonResponse
    {
        $user = $request->user();
        assert($user instanceof User);

        $locale = $request->validated('locale');
        $user->update(['locale' => $locale]);

        if ($request->hasSession()) {
            if ($locale !== null) {
                $request->session()->put('locale', $locale);
            } else {
                $request->session()->forget('locale');
            }
        }

        return UserResource::make($user->refresh())->response();
    }
}
