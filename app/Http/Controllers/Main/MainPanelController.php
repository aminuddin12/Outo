<?php

namespace App\Http\Controllers\Main;

use App\Http\Controllers\Controller;
use App\Http\Resources\MainSectionResource;
use App\Services\MainPanelService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MainPanelController extends Controller
{
    public function __construct(
        private readonly MainPanelService $mainPanelService,
    ) {}

    public function show(Request $request, string $section): Response
    {
        $definition = $this->mainPanelService->findSection($section);

        if ($definition === null) {
            abort(404);
        }

        return Inertia::render('main/main', [
            'section' => MainSectionResource::make($definition)->resolve($request),
        ]);
    }
}
