<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Article;
use App\Services\MediaService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An article without its body: lists, related stories, search results. ArticleResource adds the body.
 *
 * @mixin Article
 */
class ArticleSummaryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category_id' => $this->category_id,
            'category' => new CategoryResource($this->whenLoaded('category')),
            'author_id' => $this->author_id,
            'author' => new AuthorResource($this->whenLoaded('author')),
            'tags' => TagResource::collection($this->whenLoaded('tags')),
            'title' => $this->title,
            'title_2nd' => $this->title_2nd,
            'slug' => $this->slug,
            'summary' => $this->summary,
            'summary_2nd' => $this->summary_2nd,
            'image' => app(MediaService::class)->describe($this->image),
            'image_caption' => $this->image_caption,
            'image_caption_2nd' => $this->image_caption_2nd,
            'status' => $this->effectiveStatus()->value,
            'published_at' => $this->published_at,
            'is_featured' => $this->is_featured,
            'is_breaking' => $this->is_breaking,
            'view_count' => $this->view_count,
            'updated_at' => $this->updated_at,
        ];
    }
}
