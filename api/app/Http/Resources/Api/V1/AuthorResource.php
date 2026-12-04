<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Author;
use App\Services\MediaService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Author */
class AuthorResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            // The login behind a profile is private: it is left out of every public route.
            'user_id' => $this->when(! $request->is('api/v1/public/*'), $this->user_id),
            'name' => $this->name,
            'name_2nd' => $this->name_2nd,
            'slug' => $this->slug,
            'title' => $this->title,
            'title_2nd' => $this->title_2nd,
            'bio' => $this->bio,
            'bio_2nd' => $this->bio_2nd,
            'image' => app(MediaService::class)->describe($this->image),
            'updated_at' => $this->updated_at,
        ];
    }
}
