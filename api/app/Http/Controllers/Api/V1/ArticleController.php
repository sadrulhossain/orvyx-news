<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ArticleStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\BulkArticleStatusRequest;
use App\Http\Requests\Api\V1\StoreArticleRequest;
use App\Http\Requests\Api\V1\UpdateArticleRequest;
use App\Http\Resources\Api\V1\ArticleResource;
use App\Http\Resources\Api\V1\ArticleRevisionResource;
use App\Http\Resources\Api\V1\ArticleSummaryResource;
use App\Models\Article;
use App\Models\ArticleRevision;
use App\Models\Category;
use App\Services\MediaService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ArticleController extends Controller
{
    /** Relations every list needs, loaded together so a page costs a fixed number of queries. */
    public const LIST_RELATIONS = ['category', 'author', 'tags'];

    /**
     * List articles (public)
     *
     * Latest first, 12 per page. Filters: `category` (slug, includes its sub-categories), `tag` (slug), `author` (slug),
     * `featured=1`, `breaking=1`. Only published articles whose time has come. No authentication.
     */
    public function publicIndex(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'category' => ['sometimes', 'string', 'max:120'],
            'tag' => ['sometimes', 'string', 'max:100'],
            'author' => ['sometimes', 'string', 'max:140'],
            'featured' => ['sometimes', 'boolean'],
            'breaking' => ['sometimes', 'boolean'],
        ]);

        $articles = $this->publicQuery()
            ->when($request->query('category'), function (Builder $q, string $slug) {
                $category = Category::query()->where('slug', $slug)->first();

                $q->whereIn('category_id', $category?->selfAndDescendantIds() ?? [0]);
            })
            ->when($request->query('tag'), fn (Builder $q, string $slug) => $q->whereHas('tags', fn ($t) => $t->where('slug', $slug)))
            ->when($request->query('author'), fn (Builder $q, string $slug) => $q->whereHas('author', fn ($a) => $a->where('slug', $slug)))
            ->when($request->boolean('featured'), fn (Builder $q) => $q->where('is_featured', true))
            ->when($request->boolean('breaking'), fn (Builder $q) => $q->where('is_breaking', true))
            ->orderByDesc('published_at')->orderByDesc('id')
            ->paginate(12);

        return ArticleSummaryResource::collection($articles);
    }

    /**
     * Most read articles (public)
     *
     * By view count. `limit` 1 to 50 (default 10); `days` limits it to articles published in the last N days.
     */
    public function publicPopular(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate([
            'limit' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'days' => ['sometimes', 'integer', 'min:1', 'max:3650'],
        ]);

        $articles = $this->publicQuery()
            ->when($data['days'] ?? null, fn (Builder $q, int $days) => $q->where('published_at', '>=', now()->subDays($days)))
            ->orderByDesc('view_count')->orderByDesc('published_at')->orderByDesc('id')
            ->limit($data['limit'] ?? 10)
            ->get();

        return ArticleSummaryResource::collection($articles);
    }

    /**
     * Search articles (public)
     *
     * `q` (2 to 100 characters) is matched against title, summary and body in both languages with the database's
     * full-text index, plus a plain substring match on titles. 12 per page.
     */
    public function publicSearch(Request $request): AnonymousResourceCollection
    {
        $q = trim((string) $request->validate(['q' => ['required', 'string', 'min:2', 'max:100']])['q']);
        $like = '%'.addcslashes($q, '\\%_').'%';

        $articles = $this->publicQuery()
            ->where(fn (Builder $w) => $w
                ->whereRaw('MATCH(title, summary, body) AGAINST (? IN NATURAL LANGUAGE MODE)', [$q])
                ->orWhereRaw('MATCH(title_2nd, summary_2nd, body_2nd) AGAINST (? IN NATURAL LANGUAGE MODE)', [$q])
                ->orWhere('title', 'like', $like)
                ->orWhere('title_2nd', 'like', $like))
            ->orderByRaw('MATCH(title, summary, body) AGAINST (? IN NATURAL LANGUAGE MODE) desc', [$q])
            ->orderByDesc('published_at')->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return ArticleSummaryResource::collection($articles);
    }

    /**
     * Show a published article by slug (public)
     *
     * Counts one view and includes up to 4 related articles (same tags or category).
     */
    public function publicShow(string $slug): ArticleResource
    {
        $article = $this->publicQuery()->where('slug', $slug)->firstOrFail();

        // A plain query: no model events, so counting views never touches `updated_at` or the revalidate webhook.
        Article::query()->whereKey($article->id)->toBase()->increment('view_count');
        $article->view_count++;

        $tagIds = $article->tags->modelKeys();

        $related = $this->publicQuery()
            ->whereKeyNot($article->id)
            ->where(fn (Builder $q) => $q
                ->when($article->category_id, fn (Builder $c, int $id) => $c->orWhere('category_id', $id))
                ->when($tagIds !== [], fn (Builder $c) => $c->orWhereHas('tags', fn ($t) => $t->whereIn('tags.id', $tagIds))))
            ->when($article->category_id === null && $tagIds === [], fn (Builder $q) => $q->whereRaw('1 = 0'))
            ->orderByDesc('published_at')->orderByDesc('id')
            ->limit(4)
            ->get();

        return new ArticleResource($article->setRelation('related', $related));
    }

    /**
     * List articles
     *
     * Every article including drafts, newest first, 20 per page. Filters: `status`, `category_id`, `author_id`, `q` (title contains).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Article::class);

        $request->validate([
            'status' => ['sometimes', Rule::enum(ArticleStatus::class)],
            'category_id' => ['sometimes', 'integer'],
            'author_id' => ['sometimes', 'integer'],
            'q' => ['sometimes', 'string', 'max:100'],
        ]);

        $articles = Article::query()->with(self::LIST_RELATIONS)
            ->when($request->query('status'), fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($request->query('category_id'), fn (Builder $q, $id) => $q->where('category_id', $id))
            ->when($request->query('author_id'), fn (Builder $q, $id) => $q->where('author_id', $id))
            ->when($request->query('q'), fn (Builder $q, string $term) => $q->where('title', 'like', '%'.addcslashes($term, '\\%_').'%'))
            ->orderByDesc('id')
            ->paginate(20);

        return ArticleSummaryResource::collection($articles);
    }

    /** Show an article */
    public function show(Article $article): ArticleResource
    {
        Gate::authorize('view', $article);

        return new ArticleResource($article->load(self::LIST_RELATIONS));
    }

    /**
     * Create an article
     *
     * `body` is rich-text HTML and is sanitised server-side; disallowed tags, attributes and URL schemes are removed.
     * `tag_ids` sets the tags.
     */
    public function store(StoreArticleRequest $request): ArticleResource
    {
        $data = $request->validated();
        $tagIds = $data['tag_ids'] ?? [];
        unset($data['tag_ids']);

        // refresh(): load the database defaults (status, counters) omitted from the request.
        $article = Article::query()->create($data)->refresh();
        $article->tags()->sync($tagIds);

        return new ArticleResource($article->load(self::LIST_RELATIONS));
    }

    /**
     * Update an article
     *
     * Each change to the title or body keeps the previous text as a revision.
     */
    public function update(UpdateArticleRequest $request, Article $article): ArticleResource
    {
        $data = $request->validated();
        $tagIds = $data['tag_ids'] ?? null;
        unset($data['tag_ids']);

        $article->update($data);

        if ($tagIds !== null) {
            $article->tags()->sync($tagIds);
        }

        return new ArticleResource($article->load(self::LIST_RELATIONS));
    }

    /**
     * List an article's revisions
     *
     * Previous titles and bodies, newest first.
     */
    public function revisions(Article $article): AnonymousResourceCollection
    {
        Gate::authorize('view', $article);

        return ArticleRevisionResource::collection($article->revisions()->with('user')->orderByDesc('id')->get());
    }

    /**
     * Restore a revision
     *
     * Puts a revision's title and body (both languages) back on the article. The text it replaces becomes a new revision.
     */
    public function restoreRevision(Article $article, ArticleRevision $revision): ArticleResource
    {
        Gate::authorize('update', $article);
        abort_unless($revision->article_id === $article->id, 404);

        $article->update($revision->only(['title', 'title_2nd', 'body', 'body_2nd']));

        return new ArticleResource($article->load(self::LIST_RELATIONS));
    }

    /**
     * Change the status of several articles
     *
     * Sets `draft`, `in_review` or `published` on up to 100 articles. Articles the user may not change (live ones, for a
     * writer) are skipped; the response says how many were updated and which ids were skipped.
     */
    public function bulkStatus(BulkArticleStatusRequest $request): JsonResponse
    {
        $status = ArticleStatus::from($request->validated('status'));
        $updated = [];
        $skipped = [];

        foreach (Article::query()->whereIn('id', $request->validated('ids'))->get() as $article) {
            if ($request->user()->cannot('update', $article)) {
                $skipped[] = $article->id;

                continue;
            }

            $article->update(['status' => $status]);
            $updated[] = $article->id;
        }

        return response()->json(['data' => ['updated' => $updated, 'skipped' => $skipped]]);
    }

    /** Delete an article */
    public function destroy(Article $article, MediaService $media): Response
    {
        Gate::authorize('delete', $article);

        $media->delete($article->image);
        $article->delete();

        return response()->noContent();
    }

    /** @return Builder<Article> */
    private function publicQuery(): Builder
    {
        return Article::query()->published()->with(self::LIST_RELATIONS);
    }
}
