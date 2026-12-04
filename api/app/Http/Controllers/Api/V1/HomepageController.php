<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\UpdateHomepageSlotRequest;
use App\Http\Resources\Api\V1\ArticleSummaryResource;
use App\Jobs\SendRevalidateWebhook;
use App\Models\Article;
use App\Models\HomepageSlot;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class HomepageController extends Controller
{
    /**
     * Homepage slots (public)
     *
     * The lead story, top stories and editor's picks, each a list of published articles in the editors' order.
     * Articles that are not live yet are left out. No authentication.
     */
    public function publicShow(): JsonResponse
    {
        return response()->json(['data' => $this->slots(publishedOnly: true)]);
    }

    /**
     * List homepage slots
     *
     * Every slot with its articles, whatever their status, so editors see what is pinned.
     */
    public function index(): JsonResponse
    {
        Gate::authorize('viewAny', HomepageSlot::class);

        return response()->json(['data' => $this->slots(publishedOnly: false)]);
    }

    /**
     * Fill a homepage slot
     *
     * Replaces the slot with `article_ids`, in order. The slot's size limit applies.
     */
    public function update(UpdateHomepageSlotRequest $request, string $slot): JsonResponse
    {
        $ids = $request->validated('article_ids');

        DB::transaction(function () use ($slot, $ids): void {
            HomepageSlot::query()->where('slot', $slot)->delete();

            foreach ($ids as $i => $id) {
                HomepageSlot::query()->create(['slot' => $slot, 'position' => $i + 1, 'article_id' => $id]);
            }
        });

        SendRevalidateWebhook::dispatch(['homepage_slots']);

        return response()->json(['data' => collect($this->slots(publishedOnly: false))->firstWhere('key', $slot)]);
    }

    /** @return list<array<string, mixed>> */
    private function slots(bool $publishedOnly): array
    {
        $rows = HomepageSlot::query()
            ->with(['article' => fn ($q) => $q->with(ArticleController::LIST_RELATIONS)])
            ->orderBy('position')
            ->get()
            ->groupBy('slot');

        $result = [];

        foreach (HomepageSlot::SLOTS as $key => [$label, $limit]) {
            $articles = ($rows[$key] ?? collect())
                ->map(fn (HomepageSlot $row) => $row->article)
                ->filter(fn (?Article $a) => $a !== null && (! $publishedOnly || $this->isLive($a)))
                ->values();

            $result[] = [
                'key' => $key,
                'label' => $label,
                'limit' => $limit,
                'articles' => ArticleSummaryResource::collection($articles)->resolve(),
            ];
        }

        return $result;
    }

    private function isLive(Article $article): bool
    {
        return in_array($article->status->value, ['published', 'scheduled'], true)
            && $article->published_at !== null
            && $article->published_at->isPast();
    }
}
