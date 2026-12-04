<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreArticleImageRequest;
use App\Http\Resources\Api\V1\ArticleResource;
use App\Models\Article;
use App\Services\MediaService;
use Illuminate\Support\Facades\Gate;

class ArticleImageController extends Controller
{
    /**
     * Upload an article image
     *
     * Multipart field `image` (jpeg, png or webp). Replaces the current image;
     * WebP variants are generated in the background.
     */
    public function store(StoreArticleImageRequest $request, Article $article, MediaService $media): ArticleResource
    {
        $previous = $article->image;

        $article->update(['image' => $media->store($request->file('image'), 'articles')]);
        $media->delete($previous);

        return new ArticleResource($article);
    }

    /** Remove the article image */
    public function destroy(Article $article, MediaService $media): ArticleResource
    {
        Gate::authorize('update', $article);

        $media->delete($article->image);
        $article->update(['image' => null]);

        return new ArticleResource($article);
    }
}
