<?php

namespace App\Http\Middleware;

use App\Services\System\LocalizationService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveLocalization
{
    public function __construct(
        private readonly LocalizationService $localizationService,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $routeLocale = $request->route('locale');
        $localeParam = is_string($routeLocale) ? $routeLocale : null;

        $this->localizationService->resolveForRequest($request, $localeParam);

        return $next($request);
    }
}
