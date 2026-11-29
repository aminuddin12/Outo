<?php

namespace App\Http\Controllers\Api\v1\Main;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\v1\Main\UpdatePanelLayoutRequest;
use App\Http\Resources\UserPanelLayoutResource;
use App\Models\User\User;
use App\Services\Main\PanelLayoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PanelLayoutController extends Controller
{
    public function __construct(
        private readonly PanelLayoutService $panelLayoutService,
    ) {}

    public function show(Request $request, string $section): JsonResponse
    {
        $user = $request->user();
        assert($user instanceof User);

        $layout = $this->panelLayoutService->getForUser($user, $section);

        return UserPanelLayoutResource::make($layout)->response();
    }

    public function update(UpdatePanelLayoutRequest $request, string $section): JsonResponse
    {
        $user = $request->user();
        assert($user instanceof User);

        $layout = $this->panelLayoutService->updateForUser($user, $section, $request->validated());

        return UserPanelLayoutResource::make($layout)
            ->response()
            ->setStatusCode(200);
    }

    public function destroy(Request $request, string $section): JsonResponse
    {
        $user = $request->user();
        assert($user instanceof User);

        $layout = $this->panelLayoutService->resetForUser($user, $section);

        return UserPanelLayoutResource::make($layout)->response();
    }
}
