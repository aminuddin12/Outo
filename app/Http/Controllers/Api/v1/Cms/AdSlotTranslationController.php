<?php

namespace App\Http\Controllers\Api\v1\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\v1\Cms\UpdateAdSlotTranslationRequest;
use App\Http\Resources\PublicAdSlotResource;
use App\Models\Cms\PublicAdSlot;
use Illuminate\Http\JsonResponse;

class AdSlotTranslationController extends Controller
{
    public function update(
        UpdateAdSlotTranslationRequest $request,
        PublicAdSlot $adSlot,
        string $locale,
    ): JsonResponse {
        foreach ($request->validated() as $attribute => $value) {
            $adSlot->setTranslation($attribute, $locale, $value);
        }

        $adSlot->save();

        return PublicAdSlotResource::make($adSlot->refresh())->response();
    }
}
