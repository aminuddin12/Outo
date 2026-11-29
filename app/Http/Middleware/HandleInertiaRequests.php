<?php

namespace App\Http\Middleware;

use App\Services\NavigationService;
use App\Services\System\LocalizationService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    public function __construct(
        private readonly NavigationService $navigationService,
        private readonly LocalizationService $localizationService,
    ) {}

    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
                'roles' => fn (): array => $request->user()?->getRoleNames()->values()->all() ?? [],
                'permissions' => fn (): array => $request->user()?->getAllPermissions()->pluck('name')->values()->all() ?? [],
            ],
            'localization' => fn (): array => $this->localizationService->sharedPayload($request),
            'navigation' => fn (): ?array => $this->navigationService->forRequest($request),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
