<?php

namespace App\Http\Resources\Api\V1;

use App\Models\ArticleRevision;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ArticleRevision */
class ArticleRevisionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'article_id' => $this->article_id,
            'user' => $this->whenLoaded('user', fn () => $this->user ? ['id' => $this->user->id, 'name' => $this->user->name] : null),
            'title' => $this->title,
            'title_2nd' => $this->title_2nd,
            'body' => $this->body,
            'body_2nd' => $this->body_2nd,
            'created_at' => $this->created_at,
        ];
    }
}
