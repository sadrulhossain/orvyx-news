<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Article;
use Illuminate\Http\Request;

/** @mixin Article */
class ArticleResource extends ArticleSummaryResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'body' => $this->body,
            'body_2nd' => $this->body_2nd,
            'seo_title' => $this->seo_title,
            'seo_title_2nd' => $this->seo_title_2nd,
            'seo_description' => $this->seo_description,
            'seo_description_2nd' => $this->seo_description_2nd,
            'related' => ArticleSummaryResource::collection($this->whenLoaded('related')),
        ];
    }
}
