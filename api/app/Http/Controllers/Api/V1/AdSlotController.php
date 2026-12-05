<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\UpdateAdSlotRequest;
use App\Http\Resources\Api\V1\AdSlotResource;
use App\Models\AdSlot;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class AdSlotController extends Controller
{
    /**
     * List active advertisements (public)
     *
     * Slots that are switched on and have an image. No authentication.
     */
    public function publicIndex(): AnonymousResourceCollection
    {
        return AdSlotResource::collection(
            AdSlot::query()->where('is_active', true)->whereNotNull('image_url')->orderBy('id')->get(),
        );
    }

    /** List advertisement slots */
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', AdSlot::class);

        return AdSlotResource::collection(AdSlot::query()->orderBy('id')->get());
    }

    /** Show an advertisement slot */
    public function show(AdSlot $adSlot): AdSlotResource
    {
        Gate::authorize('view', $adSlot);

        return new AdSlotResource($adSlot);
    }

    /**
     * Update an advertisement slot
     *
     * Slots are fixed; change the image, link, alt text and whether it is shown. A slot needs an image to go live.
     */
    public function update(UpdateAdSlotRequest $request, AdSlot $adSlot): AdSlotResource
    {
        $adSlot->update($request->validated());

        return new AdSlotResource($adSlot);
    }
}
