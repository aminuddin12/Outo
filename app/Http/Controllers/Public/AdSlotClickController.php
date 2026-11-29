<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Cms\PublicAdSlot;
use App\Services\Cms\AdSlotService;
use Illuminate\Http\RedirectResponse;

class AdSlotClickController extends Controller
{
    public function __construct(
        private readonly AdSlotService $adSlotService,
    ) {}

    public function __invoke(PublicAdSlot $adSlot): RedirectResponse
    {
        if (! $adSlot->is_active) {
            abort(404);
        }

        $targetUrl = $this->adSlotService->recordClick($adSlot);

        if (str_starts_with($targetUrl, '/')) {
            return redirect($targetUrl);
        }

        return redirect()->away($targetUrl);
    }
}
