<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Moderator view. The public list uses PublicCommentResource (no email).
 *
 * @mixin Comment
 */
class CommentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'article_id' => $this->article_id,
            'article' => $this->whenLoaded('article', fn () => ['id' => $this->article->id, 'title' => $this->article->title, 'slug' => $this->article->slug]),
            'name' => $this->name,
            'email' => $this->email,
            'body' => $this->body,
            'status' => $this->status->value,
            'created_at' => $this->created_at,
        ];
    }
}
