<?php

use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Models\Author;
use App\Models\Category;
use App\Models\HomepageSlot;
use App\Models\Tag;
use Illuminate\Support\Facades\DB;

/** Makes `$count` live articles that each have a category, an author and tags. */
function liveArticles(int $count): void
{
    $tags = collect(range(1, 3))->map(fn ($i) => Tag::create(['name' => "Tag $i", 'slug' => 'tag-'.uniqid()]));

    foreach (range(1, $count) as $i) {
        $article = Article::create([
            'title' => "Ferry story $i", 'slug' => 'ferry-'.uniqid(), 'summary' => 'ferry summary', 'body' => '<p>ferry body</p>',
            'status' => ArticleStatus::Published, 'published_at' => now()->subMinutes($i),
            'category_id' => Category::create(['name' => "Cat $i", 'slug' => 'cat-'.uniqid()])->id,
            'author_id' => Author::create(['name' => "Writer $i", 'slug' => 'writer-'.uniqid()])->id,
        ]);
        $article->tags()->sync($tags->pluck('id'));
        HomepageSlot::create(['slot' => 'top_stories', 'position' => (int) HomepageSlot::max('position') + 1, 'article_id' => $article->id]);
    }
}

/** Number of SQL queries one request runs. */
function queriesFor(string $url): int
{
    DB::flushQueryLog();
    DB::enableQueryLog();
    test()->getJson($url)->assertOk();
    DB::disableQueryLog();

    return count(DB::getQueryLog());
}

it('runs the same number of queries whatever the list size (no N+1)', function (string $url) {
    liveArticles(3);
    $small = queriesFor($url);

    liveArticles(9);
    expect(queriesFor($url))->toBe($small);
})->with([
    'list' => '/api/v1/public/articles',
    'popular' => '/api/v1/public/articles/popular',
    'search' => '/api/v1/public/articles/search?q=ferry',
    'homepage' => '/api/v1/public/homepage',
    'categories' => '/api/v1/public/categories',
    'tags' => '/api/v1/public/tags',
]);

it('keeps drafts, scheduled stories and reader emails out of public answers', function () {
    $draft = Article::create(['title' => 'Secret draft', 'slug' => 'secret-draft', 'status' => ArticleStatus::Draft]);
    $later = Article::create(['title' => 'Tomorrow', 'slug' => 'tomorrow', 'status' => ArticleStatus::Scheduled, 'published_at' => now()->addDay()]);
    $live = Article::create(['title' => 'Live story', 'slug' => 'live-story', 'status' => ArticleStatus::Published]);
    $live->comments()->create(['name' => 'Ann', 'email' => 'private@example.com', 'body' => 'hello', 'status' => 'approved']);

    foreach (['/api/v1/public/articles', '/api/v1/public/articles/popular', '/api/v1/public/articles/search?q=story', '/api/v1/public/homepage'] as $url) {
        $body = $this->getJson($url)->assertOk()->getContent();
        expect($body)->not->toContain('Secret draft')->not->toContain('Tomorrow');
    }

    $this->getJson("/api/v1/public/articles/{$draft->slug}")->assertNotFound();
    $this->getJson("/api/v1/public/articles/{$later->slug}")->assertNotFound();

    expect($this->getJson("/api/v1/public/articles/{$live->slug}")->assertOk()->getContent())->not->toContain('private@example.com');
    expect($this->getJson("/api/v1/public/articles/{$live->slug}/comments")->assertOk()->getContent())->not->toContain('private@example.com');
});

it('answers every non-public route with 401 when anonymous', function () {
    $open = ['v1/health', 'v1/meta/locales', 'v1/public/', 'v1/contact', 'v1/newsletter', 'v1/articles/{slug}/comments'];

    foreach (app('router')->getRoutes() as $route) {
        $uri = $route->uri();

        if (! str_starts_with($uri, 'api/v1') || collect($open)->contains(fn ($p) => str_contains($uri, $p))) {
            continue;
        }

        $method = collect($route->methods())->first(fn ($m) => ! in_array($m, ['HEAD', 'OPTIONS']));
        $concrete = preg_replace('/\{[^}]+\}/', '1', $uri);

        $this->json($method, '/'.$concrete)->assertUnauthorized();
    }
});
