<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Services\SiteConfigurationService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SiteConfigurationController extends Controller
{
    public function __construct(
        private readonly SiteConfigurationService $siteConfigurationService,
    ) {}

    public function show(Request $request, string $section): Response
    {
        $resolved = $this->siteConfigurationService->forSection($section, $request);

        return Inertia::render($resolved['component'], $resolved['props']);
    }
}
