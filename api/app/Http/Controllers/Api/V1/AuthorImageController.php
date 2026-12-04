<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreAuthorImageRequest;
use App\Http\Resources\Api\V1\AuthorResource;
use App\Models\Author;
use App\Services\MediaService;
use Illuminate\Support\Facades\Gate;

class AuthorImageController extends Controller
{
    /**
     * Upload an author photo
     *
     * Multipart field `image` (jpeg, png or webp). Replaces the current photo.
     */
    public function store(StoreAuthorImageRequest $request, Author $author, MediaService $media): AuthorResource
    {
        $previous = $author->image;

        $author->update(['image' => $media->store($request->file('image'), 'authors')]);
        $media->delete($previous);

        return new AuthorResource($author);
    }

    /** Remove the author photo */
    public function destroy(Author $author, MediaService $media): AuthorResource
    {
        Gate::authorize('update', $author);

        $media->delete($author->image);
        $author->update(['image' => null]);

        return new AuthorResource($author);
    }
}
