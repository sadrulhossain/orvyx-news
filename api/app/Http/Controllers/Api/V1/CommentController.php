<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\CommentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreCommentRequest;
use App\Http\Requests\Api\V1\UpdateCommentRequest;
use App\Http\Resources\Api\V1\CommentResource;
use App\Http\Resources\Api\V1\PublicCommentResource;
use App\Models\Article;
use App\Models\Comment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CommentController extends Controller
{
    /**
     * List approved comments of an article (public)
     *
     * Oldest first, 20 per page. Name, text and time only; never the email. 404 when the article is not live.
     */
    public function publicIndex(string $slug): AnonymousResourceCollection
    {
        $article = Article::query()->published()->where('slug', $slug)->firstOrFail();

        return PublicCommentResource::collection(
            $article->comments()->where('status', CommentStatus::Approved)->orderBy('id')->paginate(20),
        );
    }

    /**
     * Post a comment (public)
     *
     * Needs a valid captcha (`captcha_id`, `captcha_answer`); `website` is a honeypot and must stay empty. Throttled per IP.
     * The comment is stored as pending and shows up after a moderator approves it.
     */
    public function store(StoreCommentRequest $request, string $slug): JsonResponse
    {
        $article = Article::query()->published()->where('slug', $slug)->firstOrFail();

        $article->comments()->create($request->safe()->only(['name', 'email', 'body']) + ['status' => CommentStatus::Pending]);

        return response()->json(['data' => ['received' => true]], 201);
    }

    /**
     * List comments
     *
     * Newest first, 20 per page. Filters: `?status=pending|approved|rejected`, `?article=<id>`.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Comment::class);

        $data = $request->validate([
            'status' => ['sometimes', Rule::enum(CommentStatus::class)],
            'article' => ['sometimes', 'integer'],
        ]);

        return CommentResource::collection(
            Comment::query()->with('article:id,title,slug')
                ->when($data['status'] ?? null, fn ($q, string $status) => $q->where('status', $status))
                ->when($data['article'] ?? null, fn ($q, int $id) => $q->where('article_id', $id))
                ->orderByDesc('id')
                ->paginate(20)
                ->withQueryString(),
        );
    }

    /** Show a comment */
    public function show(Comment $comment): CommentResource
    {
        Gate::authorize('view', $comment);

        return new CommentResource($comment->load('article:id,title,slug'));
    }

    /**
     * Moderate a comment
     *
     * Sets `status` to pending, approved or rejected.
     */
    public function update(UpdateCommentRequest $request, Comment $comment): CommentResource
    {
        $comment->update($request->validated());

        return new CommentResource($comment->load('article:id,title,slug'));
    }

    /** Delete a comment */
    public function destroy(Comment $comment): Response
    {
        Gate::authorize('delete', $comment);

        $comment->delete();

        return response()->noContent();
    }
}
