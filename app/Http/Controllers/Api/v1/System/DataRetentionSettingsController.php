<?php

namespace App\Http\Controllers\Api\v1\System;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\v1\System\UpdateDataRetentionSettingsRequest;
use App\Http\Responses\ApiResponse;
use App\Services\Cms\CmsDataRetentionService;
use App\Settings\CmsDataRetentionSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DataRetentionSettingsController extends Controller
{
    public function __construct(
        private readonly CmsDataRetentionSettings $settings,
        private readonly CmsDataRetentionService $retentionService,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        abort_unless($user !== null && ($user->hasRole('superadmin') || $user->can('cms.retention.manage')), 403);

        return ApiResponse::success($this->retentionService->settingsPayload());
    }

    public function update(UpdateDataRetentionSettingsRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $previousValue = $this->settings->trash_retention_period;
        $this->settings->fill($validated);
        $this->settings->save();

        activity('system')
            ->causedBy($request->user())
            ->withProperties([
                'setting' => 'data_retention.trash_retention_period',
                'previous_value' => $previousValue,
                'new_value' => $this->settings->trash_retention_period,
            ])
            ->log('CMS trash retention period changed');

        return ApiResponse::success($this->retentionService->settingsPayload());
    }
}
