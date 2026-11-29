<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\PublicPageResource;
use App\Services\PublicPageService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PublicPageController extends Controller
{
    public function __construct(
        private readonly PublicPageService $publicPageService,
    ) {}

    public function home(Request $request): Response
    {
        return $this->renderSlug($request, 'home');
    }

    public function show(Request $request, string $slug): Response
    {
        return $this->renderSlug($request, $slug);
    }

    private function renderSlug(Request $request, string $slug): Response
    {
        $page = $this->publicPageService->findPage($slug, $request);

        if ($page === null) {
            abort(404);
        }

        return Inertia::render('public/main', [
            'site' => $this->publicPageService->siteMetadata($request),
            'page' => PublicPageResource::make($page)->resolve($request),
        ]);
    }
}
