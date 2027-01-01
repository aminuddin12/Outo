<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Cms\PublicPage;
use App\Models\User\User;
use App\Services\CompanyProfileService;
use App\Services\DynamicSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DynamicSettingsController extends Controller
{
    public function __construct(
        private readonly DynamicSettingsService $dynamicSettingsService,
        private readonly CompanyProfileService $companyProfileService,
    ) {}

    public function index(Request $request): Response
    {
        return $this->show($request, 'company-profile');
    }

    public function show(Request $request, string $section): Response
    {
        $user = $request->user();
        assert($user instanceof User);

        $machineName = str_replace('-', '_', $section);
        $dynamicData = $this->dynamicSettingsService->getModuleData($machineName);

        $pages = PublicPage::query()
            ->published()
            ->ordered()
            ->get()
            ->map(fn ($page): array => [
                'id' => $page->id,
                'title' => $page->title,
            ])
            ->values()
            ->all();

        // Data legacy CompanyProfile tetap dikirim sebagai fallback jika diperlukan
        $companyProfile = $this->companyProfileService->getForUser($user);

        return Inertia::render('cp-settings/main', [
            'module' => $section,
            'category' => $dynamicData['category'],
            'groups' => $dynamicData['groups'],
            'settings' => $dynamicData['settings'],
            'companyProfile' => $companyProfile,
            'options' => $this->companyProfileService->options(),
            'pages' => $pages,
        ]);
    }

    public function update(Request $request, string $section): RedirectResponse
    {
        $user = $request->user();
        assert($user instanceof User);

        $machineName = str_replace('-', '_', $section);
        $values = $request->except(['_token', '_method']);

        $this->dynamicSettingsService->updateSettings($machineName, $values, $user->id);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Pengaturan berhasil diperbarui.'),
        ]);

        return back();
    }
}
