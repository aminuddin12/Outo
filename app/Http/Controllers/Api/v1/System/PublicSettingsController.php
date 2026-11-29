<?php

namespace App\Http\Controllers\Api\v1\System;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\v1\System\UpdatePublicSettingsRequest;
use App\Http\Resources\PublicSettingsResource;
use App\Services\Cms\PublicPageManagerService;
use App\Settings\PublicCmsSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicSettingsController extends Controller
{
    public function __construct(
        private readonly PublicCmsSettings $settings,
        private readonly PublicPageManagerService $managerService,
    ) {}

    public function show(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('system.settings') || $request->user()?->hasRole('admin'), 403);

        return PublicSettingsResource::make($this->settings)->response();
    }

    public function update(UpdatePublicSettingsRequest $request): JsonResponse
    {
        $updated = $this->managerService->updatePublicSettings(
            $request->validated(),
            $request->user()?->id,
        );

        return PublicSettingsResource::make($updated)->response();
    }
}
