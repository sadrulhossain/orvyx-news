<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreTagRequest;
use App\Http\Requests\Api\V1\UpdateTagRequest;
use App\Http\Resources\Api\V1\TagResource;
use App\Models\Tag;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class TagController extends Controller
{
    /**
     * List tags (public)
     *
     * Only tags with at least one published article, by name. No authentication.
     */
    public function publicIndex(): AnonymousResourceCollection
    {
        return TagResource::collection(
            Tag::query()->whereHas('articles', fn ($q) => $q->published())->orderBy('name')->get(),
        );
    }

    /** List tags */
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Tag::class);

        return TagResource::collection(Tag::query()->orderBy('name')->get());
    }

    /** Show a tag */
    public function show(Tag $tag): TagResource
    {
        Gate::authorize('view', $tag);

        return new TagResource($tag);
    }

    /** Create a tag */
    public function store(StoreTagRequest $request): TagResource
    {
        return new TagResource(Tag::query()->create($request->validated())->refresh());
    }

    /** Update a tag */
    public function update(UpdateTagRequest $request, Tag $tag): TagResource
    {
        $tag->update($request->validated());

        return new TagResource($tag);
    }

    /**
     * Delete a tag
     *
     * It is removed from every article that carried it.
     */
    public function destroy(Tag $tag): Response
    {
        Gate::authorize('delete', $tag);

        $tag->delete();

        return response()->noContent();
    }
}
