<?php

namespace App\Http\Controllers\Api\v1\System;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\v1\System\UpdateLocalizationSettingsRequest;
use App\Http\Resources\LocalizationSettingsResource;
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
        abort_unless($request->user()?->can('system.settings') || $request->user()?->hasRole('admin'), 403);

        return LocalizationSettingsResource::make($this->localizationService->settings())
            ->additional([
                'catalog' => $this->localizationService->supportedLocalesCatalog(),
            ])
            ->response();
    }

    public function update(UpdateLocalizationSettingsRequest $request): JsonResponse
    {
        $updated = $this->localizationService->updateSettings(
            $request->validated(),
            $request->user()?->id,
        );

        return LocalizationSettingsResource::make($updated)
            ->additional([
                'catalog' => $this->localizationService->supportedLocalesCatalog(),
            ])
            ->response();
    }

    public function available(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('system.settings') || $request->user()?->hasRole('admin'), 403);

        return response()->json([
            'data' => $this->localizationService->availableCatalog(),
        ]);
    }

    public function syncLang(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('system.settings') || $request->user()?->hasRole('admin'), 403);

        $locales = $request->input('locales');
        $targetLocales = is_array($locales) && $locales !== []
            ? $locales
            : $this->localizationService->settings()->supported_locales;

        $synced = $this->localizationService->syncLanguagePacks($targetLocales);

        return response()->json([
            'message' => 'Language packs synchronized.',
            'synced' => $synced,
        ]);
    }
}
