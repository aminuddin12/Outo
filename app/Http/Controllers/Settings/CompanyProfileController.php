<?php

namespace App\Http\Controllers\Settings;

use App\Http\Requests\Settings\CompanyProfileUpdateRequest;
use App\Http\Resources\CompanyProfileResource;
use App\Models\User\User;
use App\Services\CompanyProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Inertia\Response;

class CompanyProfileController
{
    public function __construct(
        private readonly CompanyProfileService $companyProfileService,
    ) {}

    public function edit(Request $request): Response
    {
        $user = $request->user();
        assert($user instanceof User);

        $companyProfile = $this->companyProfileService->getForUser($user);
        $dynamicData = app(\App\Services\DynamicSettingsService::class)->getModuleData('company_profile');

        return Inertia::render('cp-settings/main', [
            'module' => 'company-profile',
            'category' => $dynamicData['category'],
            'groups' => $dynamicData['groups'],
            'settings' => $dynamicData['settings'],
            'companyProfile' => CompanyProfileResource::make($companyProfile)->resolve($request),
            'options' => $this->companyProfileService->options(),
        ]);
    }

    public function update(CompanyProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        assert($user instanceof User);

        $logo = $request->file('logo');
        $uploadedLogo = $logo instanceof UploadedFile ? $logo : null;

        $this->companyProfileService->updateForUser(
            $user,
            $request->validated(),
            $uploadedLogo,
            $request->boolean('remove_logo'),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Company profile updated.')]);

        return to_route('cp-settings.edit');
    }
}
