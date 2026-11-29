<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\PublicPageResource;
use App\Services\PublicPageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PublicPageController extends Controller
{
    public function __construct(
        private readonly PublicPageService $publicPageService,
    ) {}

    public function home(Request $request): Response|RedirectResponse
    {
        $localizationContext = $request->attributes->get('localization_context');
        if (is_array($localizationContext) && isset($localizationContext['redirectUrl']) && is_string($localizationContext['redirectUrl'])) {
            return redirect()->to($localizationContext['redirectUrl'], 302);
        }

        $defaultSlug = $this->publicPageService->resolveDefaultSlug();

        if ($this->publicPageService->shouldRedirectDefaultEntry()) {
            return to_route('public.page', ['slug' => $defaultSlug]);
        }

        return $this->renderSlug($request, $defaultSlug, 'home');
    }

    public function show(Request $request, string $slug): Response|RedirectResponse
    {
        $localizationContext = $request->attributes->get('localization_context');
        if (is_array($localizationContext) && isset($localizationContext['redirectUrl']) && is_string($localizationContext['redirectUrl'])) {
            return redirect()->to($localizationContext['redirectUrl'], 302);
        }

        return $this->renderSlug($request, $slug, $slug);
    }

    public function localizedHome(Request $request, string $locale): Response|RedirectResponse
    {
        $defaultSlug = $this->publicPageService->resolveDefaultSlug();

        if ($this->publicPageService->shouldRedirectDefaultEntry()) {
            return to_route('localized.public.page', ['locale' => $locale, 'slug' => $defaultSlug]);
        }

        return $this->renderSlug($request, $defaultSlug, 'home');
    }

    public function localizedShow(Request $request, string $locale, string $slug): Response
    {
        return $this->renderSlug($request, $slug, $slug);
    }

    private function renderSlug(Request $request, string $slug, string $requestedSlug): Response
    {
        $page = $this->publicPageService->findPage($slug, $request, $requestedSlug);

        if ($page === null) {
            abort(404);
        }

        $site = $page['_site'] ?? $this->publicPageService->siteMetadata($request);
        unset($page['_site']);

        return Inertia::render('public/main', [
            'site' => $site,
            'page' => PublicPageResource::make($page)->resolve($request),
        ]);
    }
}
