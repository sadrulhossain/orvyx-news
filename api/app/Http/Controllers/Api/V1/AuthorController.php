<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreAuthorRequest;
use App\Http\Requests\Api\V1\UpdateAuthorRequest;
use App\Http\Resources\Api\V1\AuthorResource;
use App\Models\Author;
use App\Services\MediaService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class AuthorController extends Controller
{
    /**
     * List authors (public)
     *
     * Authors with at least one published article, by name. No authentication.
     */
    public function publicIndex(): AnonymousResourceCollection
    {
        return AuthorResource::collection(
            Author::query()->whereHas('articles', fn ($q) => $q->published())->orderBy('name')->get(),
        );
    }

    /** Show an author by slug (public) */
    public function publicShow(string $slug): AuthorResource
    {
        return new AuthorResource(Author::query()->where('slug', $slug)->firstOrFail());
    }

    /** List authors */
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Author::class);

        return AuthorResource::collection(Author::query()->orderBy('name')->get());
    }

    /** Show an author */
    public function show(Author $author): AuthorResource
    {
        Gate::authorize('view', $author);

        return new AuthorResource($author);
    }

    /** Create an author */
    public function store(StoreAuthorRequest $request): AuthorResource
    {
        return new AuthorResource(Author::query()->create($request->validated())->refresh());
    }

    /** Update an author */
    public function update(UpdateAuthorRequest $request, Author $author): AuthorResource
    {
        $author->update($request->validated());

        return new AuthorResource($author);
    }

    /**
     * Delete an author
     *
     * Their articles are kept without a byline.
     */
    public function destroy(Author $author, MediaService $media): Response
    {
        Gate::authorize('delete', $author);

        $media->delete($author->image);
        $author->delete();

        return response()->noContent();
    }
}
