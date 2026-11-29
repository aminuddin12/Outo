<?php

namespace App\Http\Controllers\Main;

use App\Http\Controllers\Controller;
use App\Http\Resources\MainSectionResource;
use App\Http\Resources\UserPanelLayoutResource;
use App\Models\User\User;
use App\Services\Main\PanelLayoutService;
use App\Services\MainPanelService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MainPanelController extends Controller
{
    public function __construct(
        private readonly MainPanelService $mainPanelService,
        private readonly PanelLayoutService $panelLayoutService,
    ) {}

    public function show(Request $request, string $section): Response
    {
        $definition = $this->mainPanelService->findSection($section);

        if ($definition === null) {
            abort(404);
        }

        $user = $request->user();
        assert($user instanceof User);

        $userLayout = $this->panelLayoutService->getForUser($user, $section);

        return Inertia::render('main/main', [
            'section' => MainSectionResource::make($definition)->resolve($request),
            'userLayout' => UserPanelLayoutResource::make($userLayout)->resolve($request),
        ]);
    }
}
