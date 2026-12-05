<?php

namespace App\Http\Resources\Api\V1;

use App\Models\AdSlot;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin AdSlot */
class AdSlotResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'key' => $this->key,
            'name' => $this->name,
            'image_url' => $this->image_url,
            'link_url' => $this->link_url,
            'alt' => $this->alt,
            'is_active' => $this->is_active,
        ];
    }
}
