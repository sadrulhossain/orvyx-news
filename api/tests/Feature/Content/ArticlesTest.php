<?php

use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Models\Author;
use App\Models\Category;
use App\Models\Menu;
use App\Models\Tag;
use App\Models\User;
use Database\Seeders\NewsModuleSeeder;
use Database\Seeders\Site\SiteNewsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('uploads');
    $this->seed(NewsModuleSeeder::class);
});

function live(array $attributes = []): Article
{
    static $n = 0;
    $n++;

    return Article::create($attributes + ['title' => "Story {$n}", 'slug' => "story-{$n}", 'status' => 'published', 'published_at' => now()->subHours($n)]);
}

it('requires authentication and the module permission', function () {
    foreach (['articles', 'categories', 'tags', 'authors'] as $module) {
        $this->getJson("/api/v1/{$module}")->assertUnauthorized();
    }

    actingAsRole('nobody');

    foreach (['articles', 'categories', 'tags', 'authors'] as $module) {
        $this->getJson("/api/v1/{$module}")->assertForbidden();
    }
});

it('serves only articles that are live to readers, newest first', function () {
    live(['title' => 'Old', 'slug' => 'old', 'published_at' => now()->subDays(2)]);
    live(['title' => 'New', 'slug' => 'new', 'published_at' => now()->subDay()]);
    Article::create(['title' => 'Draft', 'slug' => 'draft']);
    Article::create(['title' => 'Review', 'slug' => 'review', 'status' => 'in_review']);
    Article::create(['title' => 'Later', 'slug' => 'later', 'status' => 'scheduled', 'published_at' => now()->addDay()]);

    $this->getJson('/api/v1/public/articles')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.slug', 'new')
        ->assertJsonPath('data.1.slug', 'old')
        ->assertJsonMissingPath('data.0.body');

    foreach (['draft', 'review', 'later'] as $slug) {
        $this->getJson("/api/v1/public/articles/{$slug}")->assertNotFound();
    }
});

it('shows a scheduled article once its time has passed', function () {
    $article = Article::create(['title' => 'Soon', 'slug' => 'soon', 'status' => 'scheduled', 'published_at' => now()->addMinute()]);
    $this->getJson('/api/v1/public/articles/soon')->assertNotFound();

    $this->travel(2)->minutes();

    $this->getJson('/api/v1/public/articles/soon')->assertOk()->assertJsonPath('data.status', 'published');
    expect($article->refresh()->status)->toBe(ArticleStatus::Scheduled);
});

it('filters by category with its sub-categories, tag, author, featured and breaking', function () {
    $world = Category::create(['name' => 'World', 'slug' => 'world']);
    $asia = Category::create(['name' => 'Asia', 'slug' => 'asia', 'parent_id' => $world->id]);
    $sport = Category::create(['name' => 'Sport', 'slug' => 'sport']);
    $tag = Tag::create(['name' => 'Cricket', 'slug' => 'cricket']);
    $author = Author::create(['name' => 'A. Writer', 'slug' => 'a-writer']);

    live(['slug' => 'in-world', 'category_id' => $world->id, 'is_featured' => true]);
    live(['slug' => 'in-asia', 'category_id' => $asia->id, 'is_breaking' => true]);
    live(['slug' => 'in-sport', 'category_id' => $sport->id, 'author_id' => $author->id])->tags()->attach($tag);

    $slugs = fn (string $query) => collect($this->getJson("/api/v1/public/articles?{$query}")->assertOk()->json('data'))->pluck('slug')->sort()->values()->all();

    expect($slugs('category=world'))->toBe(['in-asia', 'in-world'])
        ->and($slugs('category=asia'))->toBe(['in-asia'])
        ->and($slugs('category=nope'))->toBe([])
        ->and($slugs('tag=cricket'))->toBe(['in-sport'])
        ->and($slugs('author=a-writer'))->toBe(['in-sport'])
        ->and($slugs('featured=1'))->toBe(['in-world'])
        ->and($slugs('breaking=1'))->toBe(['in-asia']);
});

it('lists the most read articles', function () {
    $a = live(['slug' => 'a']);
    $b = live(['slug' => 'b']);
    $c = live(['slug' => 'c', 'published_at' => now()->subDays(40)]);
    Article::whereKey($a->id)->update(['view_count' => 10]);
    Article::whereKey($b->id)->update(['view_count' => 99]);
    Article::whereKey($c->id)->update(['view_count' => 500]);
    $hidden = Article::create(['title' => 'Draft', 'slug' => 'hidden', 'view_count' => 9999]);
    Article::whereKey($hidden->id)->update(['view_count' => 9999]);

    $order = fn (string $query = '') => collect($this->getJson("/api/v1/public/articles/popular{$query}")->assertOk()->json('data'))->pluck('slug')->all();

    expect($order())->toBe(['c', 'b', 'a'])
        ->and($order('?limit=2'))->toBe(['c', 'b'])
        ->and($order('?days=30'))->toBe(['b', 'a']);

    $this->getJson('/api/v1/public/articles/popular?limit=500')->assertUnprocessable();
});

it('searches titles in both languages, only among live articles', function () {
    live(['title' => 'Harbour expansion approved', 'slug' => 'harbour', 'title_2nd' => 'বন্দর সম্প্রসারণ অনুমোদিত']);
    live(['title' => 'Cricket final tonight', 'slug' => 'cricket']);
    Article::create(['title' => 'Harbour secret draft', 'slug' => 'harbour-draft']);

    $found = fn (string $q) => collect($this->getJson('/api/v1/public/articles/search?q='.urlencode($q))->assertOk()->json('data'))->pluck('slug')->all();

    expect($found('harbour'))->toBe(['harbour'])
        ->and($found('বন্দর'))->toBe(['harbour'])
        ->and($found('nothing here'))->toBe([]);

    $this->getJson('/api/v1/public/articles/search')->assertUnprocessable();
    $this->getJson('/api/v1/public/articles/search?q=a')->assertUnprocessable();
    // LIKE wildcards in the query are literal.
    expect($found('100%'))->toBe([]);
});

it('shows an article with related stories and counts the view', function () {
    $cat = Category::create(['name' => 'News', 'slug' => 'news']);
    $tag = Tag::create(['name' => 'Budget', 'slug' => 'budget']);
    $main = live(['slug' => 'main', 'category_id' => $cat->id]);
    $main->tags()->attach($tag);
    live(['slug' => 'same-category', 'category_id' => $cat->id]);
    live(['slug' => 'same-tag'])->tags()->attach($tag);
    live(['slug' => 'unrelated']);

    $response = $this->getJson('/api/v1/public/articles/main')->assertOk()
        ->assertJsonPath('data.view_count', 1)
        ->assertJsonPath('data.tags.0.slug', 'budget');

    $related = collect($response->json('data.related'))->pluck('slug')->sort()->values()->all();
    expect($related)->toBe(['same-category', 'same-tag']);

    $this->getJson('/api/v1/public/articles/main')->assertJsonPath('data.view_count', 2);
    expect($main->refresh()->view_count)->toBe(2);
});

it('does not touch updated_at when counting a view', function () {
    $article = live(['slug' => 'quiet']);
    Article::whereKey($article->id)->update(['updated_at' => now()->subYear()]);
    $before = $article->refresh()->updated_at;

    $this->getJson('/api/v1/public/articles/quiet')->assertOk();

    expect($article->refresh()->updated_at->equalTo($before))->toBeTrue();
});

it('sanitises the rich-text body of both languages on create and update', function () {
    actingAsRole('editor', ['articles.create', 'articles.update']);
    $dirty = '<p>Hello <strong>world</strong></p><script>alert(1)</script>'
        .'<a href="javascript:alert(2)" onclick="x()">bad</a> <a href="https://example.com" target="_blank">ok</a>'
        .'<img src="https://example.com/a.png" onerror="y()"><iframe src="https://evil.test"></iframe>';

    $response = $this->postJson('/api/v1/articles', ['title' => 'T', 'slug' => 't', 'body' => $dirty, 'body_2nd' => $dirty])->assertCreated();

    foreach (['body', 'body_2nd'] as $field) {
        expect($response->json("data.{$field}"))->toContain('<p>Hello <strong>world</strong></p>')
            ->toContain('href="https://example.com"')
            ->not->toContain('<script')
            ->not->toContain('javascript:')
            ->not->toContain('onclick')
            ->not->toContain('onerror')
            ->not->toContain('<iframe');
    }

    $this->patchJson('/api/v1/articles/'.$response->json('data.id'), ['body' => '<p>x</p><script>1</script>'])
        ->assertOk()->assertJsonPath('data.body', '<p>x</p>');
});

it('creates, shows, updates and deletes an article with category, author and tags', function () {
    $cat = Category::create(['name' => 'News', 'slug' => 'news']);
    $author = Author::create(['name' => 'A', 'slug' => 'a']);
    $one = Tag::create(['name' => 'One', 'slug' => 'one']);
    $two = Tag::create(['name' => 'Two', 'slug' => 'two']);
    actingAsRole('editor', ['articles.view', 'articles.create', 'articles.update', 'articles.delete']);

    $id = $this->postJson('/api/v1/articles', [
        'title' => 'T', 'title_2nd' => 'শিরোনাম', 'slug' => 't', 'category_id' => $cat->id, 'author_id' => $author->id,
        'tag_ids' => [$one->id, $two->id], 'is_featured' => true, 'summary' => 'S', 'image_caption' => 'Cap',
        'seo_title' => 'SEO', 'seo_title_2nd' => 'এসইও',
    ])->assertCreated()
        ->assertJsonPath('data.status', 'draft')
        ->assertJsonPath('data.published_at', null)
        ->assertJsonPath('data.is_featured', true)
        ->assertJsonPath('data.is_breaking', false)
        ->assertJsonPath('data.view_count', 0)
        ->assertJsonPath('data.title_2nd', 'শিরোনাম')
        ->assertJsonPath('data.category.slug', 'news')
        ->assertJsonPath('data.author.slug', 'a')
        ->assertJsonCount(2, 'data.tags')
        ->json('data.id');

    $this->getJson("/api/v1/articles/{$id}")->assertOk()->assertJsonPath('data.seo_title_2nd', 'এসইও');
    $this->getJson('/api/v1/articles')->assertOk()->assertJsonCount(1, 'data')->assertJsonMissingPath('data.0.body');

    $this->patchJson("/api/v1/articles/{$id}", ['tag_ids' => [$two->id], 'category_id' => null])
        ->assertOk()->assertJsonCount(1, 'data.tags')->assertJsonPath('data.category', null);
    $this->patchJson("/api/v1/articles/{$id}", ['title' => 'T2'])->assertOk()->assertJsonCount(1, 'data.tags');

    $this->deleteJson("/api/v1/articles/{$id}")->assertNoContent();
    expect(Article::count())->toBe(0)->and(Tag::count())->toBe(2);
});

it('filters the admin list', function () {
    $cat = Category::create(['name' => 'C', 'slug' => 'c']);
    Article::create(['title' => 'Alpha story', 'slug' => 'alpha', 'category_id' => $cat->id]);
    Article::create(['title' => 'Beta story', 'slug' => 'beta', 'status' => 'in_review']);
    actingAsRole('editor', ['articles.view']);

    $count = fn (string $query) => count($this->getJson("/api/v1/articles?{$query}")->assertOk()->json('data'));

    expect($count('status=in_review'))->toBe(1)
        ->and($count('q=alpha'))->toBe(1)
        ->and($count("category_id={$cat->id}"))->toBe(1)
        ->and($count('status=draft&q=beta'))->toBe(0);
    $this->getJson('/api/v1/articles?status=archived')->assertUnprocessable();
});

it('sets the publication time from the status', function () {
    actingAsRole('editor', ['articles.create', 'articles.update']);

    $now = $this->postJson('/api/v1/articles', ['title' => 'N', 'slug' => 'n', 'status' => 'published'])
        ->assertCreated()->assertJsonPath('data.status', 'published');
    expect($now->json('data.published_at'))->not->toBeNull();

    $future = now()->addDays(2)->startOfSecond();
    $this->postJson('/api/v1/articles', ['title' => 'F', 'slug' => 'f', 'status' => 'scheduled', 'published_at' => $future->toIso8601String()])
        ->assertCreated()->assertJsonPath('data.status', 'scheduled');

    // A future time on a "published" article is a schedule; a past time on a "scheduled" one is already live.
    $this->postJson('/api/v1/articles', ['title' => 'G', 'slug' => 'g', 'status' => 'published', 'published_at' => $future->toIso8601String()])
        ->assertCreated()->assertJsonPath('data.status', 'scheduled');
    $this->postJson('/api/v1/articles', ['title' => 'H', 'slug' => 'h', 'status' => 'scheduled', 'published_at' => now()->subDay()->toIso8601String()])
        ->assertCreated()->assertJsonPath('data.status', 'published');

    $id = $now->json('data.id');
    $this->patchJson("/api/v1/articles/{$id}", ['status' => 'draft'])->assertOk()->assertJsonPath('data.status', 'draft');
});

it('keeps the previous title and body as revisions', function () {
    actingAsRole('editor', ['articles.view', 'articles.create', 'articles.update']);
    $id = $this->postJson('/api/v1/articles', ['title' => 'First', 'slug' => 'rev', 'body' => '<p>one</p>', 'body_2nd' => '<p>এক</p>'])->json('data.id');

    $this->getJson("/api/v1/articles/{$id}/revisions")->assertOk()->assertJsonCount(0, 'data');

    $this->patchJson("/api/v1/articles/{$id}", ['body' => '<p>two</p>'])->assertOk();
    $this->patchJson("/api/v1/articles/{$id}", ['is_featured' => true])->assertOk(); // no text change, no revision
    $this->patchJson("/api/v1/articles/{$id}", ['title' => 'Second'])->assertOk();

    $revisions = $this->getJson("/api/v1/articles/{$id}/revisions")->assertOk()->assertJsonCount(2, 'data');
    $revisions->assertJsonPath('data.0.title', 'First')->assertJsonPath('data.0.body', '<p>two</p>')
        ->assertJsonPath('data.1.body', '<p>one</p>')->assertJsonPath('data.1.body_2nd', '<p>এক</p>')
        ->assertJsonPath('data.1.user.id', auth('api')->id());
});

it('forbids writes without the matching permission', function () {
    $article = Article::create(['title' => 'T', 'slug' => 't']);
    actingAsRole('viewer', ['articles.view', 'tags.view', 'authors.view']);

    $this->postJson('/api/v1/articles', ['title' => 'x', 'slug' => 'x'])->assertForbidden();
    $this->patchJson("/api/v1/articles/{$article->id}", ['title' => 'x'])->assertForbidden();
    $this->deleteJson("/api/v1/articles/{$article->id}")->assertForbidden();
    $this->postJson('/api/v1/tags', ['name' => 'x', 'slug' => 'x'])->assertForbidden();
    $this->postJson('/api/v1/authors', ['name' => 'x', 'slug' => 'x'])->assertForbidden();
    expect(Article::count())->toBe(1);
});

it('validates articles', function () {
    Article::create(['title' => 'T', 'slug' => 'taken']);
    actingAsRole('editor', ['articles.create', 'articles.update']);

    $bad = $this->postJson('/api/v1/articles', [
        'slug' => 'Not A Slug', 'category_id' => 999, 'author_id' => 999, 'status' => 'archived',
        'is_featured' => 'maybe', 'published_at' => 'soon', 'tag_ids' => [999],
    ])->assertUnprocessable();
    expect(array_keys($bad->json('error.details')))->toEqualCanonicalizing(['title', 'slug', 'category_id', 'author_id', 'status', 'is_featured', 'published_at', 'tag_ids.0']);

    $dup = $this->postJson('/api/v1/articles', ['title' => 'T', 'slug' => 'taken'])->assertUnprocessable();
    expect(array_keys($dup->json('error.details')))->toEqual(['slug']);

    $scheduled = $this->postJson('/api/v1/articles', ['title' => 'T', 'slug' => 'sch', 'status' => 'scheduled'])->assertUnprocessable();
    expect(array_keys($scheduled->json('error.details')))->toEqual(['published_at']);

    $long = $this->postJson('/api/v1/articles', ['title' => 'T', 'slug' => 'long', 'seo_title' => str_repeat('x', 71)])->assertUnprocessable();
    expect(array_keys($long->json('error.details')))->toEqual(['seo_title']);
});

it('uploads and removes an article image', function () {
    $article = Article::create(['title' => 'T', 'slug' => 't']);
    actingAsRole('editor', ['articles.update']);

    $this->post("/api/v1/articles/{$article->id}/image", ['image' => UploadedFile::fake()->image('a.jpg', 1000, 600)], ['Accept' => 'application/json'])->assertOk();
    $path = $article->refresh()->image;
    expect($path)->toMatch('#^articles/[a-z0-9]{32}/original\.jpg$#');
    Storage::disk('uploads')->assertExists($path);

    $this->deleteJson("/api/v1/articles/{$article->id}/image")->assertOk()->assertJsonPath('data.image', null);
    expect(Storage::disk('uploads')->allFiles())->toBe([]);

    actingAsRole('viewer', ['articles.view']);
    $this->post("/api/v1/articles/{$article->id}/image", ['image' => UploadedFile::fake()->image('a.jpg')], ['Accept' => 'application/json'])->assertForbidden();
});

it('manages nested categories', function () {
    actingAsRole('editor', ['categories.view', 'categories.create', 'categories.update', 'categories.delete']);

    $parent = $this->postJson('/api/v1/categories', ['name' => 'World', 'name_2nd' => 'বিশ্ব', 'slug' => 'world'])
        ->assertCreated()->assertJsonPath('data.sort_order', 0)->assertJsonPath('data.parent_id', null)->json('data.id');
    $child = $this->postJson('/api/v1/categories', ['name' => 'Asia', 'slug' => 'asia', 'parent_id' => $parent])
        ->assertCreated()->assertJsonPath('data.parent_id', $parent)->json('data.id');
    $grand = $this->postJson('/api/v1/categories', ['name' => 'South Asia', 'slug' => 'south-asia', 'parent_id' => $child])->assertCreated()->json('data.id');

    // Not under itself or under its own descendants.
    $this->patchJson("/api/v1/categories/{$parent}", ['parent_id' => $parent])->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['parent_id']]]);
    $this->patchJson("/api/v1/categories/{$parent}", ['parent_id' => $grand])->assertUnprocessable();
    $this->patchJson("/api/v1/categories/{$grand}", ['parent_id' => $parent])->assertOk()->assertJsonPath('data.parent_id', $parent);
    $this->postJson('/api/v1/categories', ['name' => 'X', 'slug' => 'x', 'parent_id' => 9999])->assertUnprocessable();

    $this->deleteJson("/api/v1/categories/{$parent}")->assertNoContent();
    expect(Category::find($child)->parent_id)->toBeNull();
    $this->getJson('/api/v1/public/categories')->assertOk()->assertJsonPath('data.0.parent_id', null);
});

it('keeps articles when their category is deleted', function () {
    $cat = Category::create(['name' => 'News', 'slug' => 'news']);
    $article = Article::create(['title' => 'T', 'slug' => 't', 'category_id' => $cat->id]);
    actingAsRole('editor', ['categories.delete']);

    $this->deleteJson("/api/v1/categories/{$cat->id}")->assertNoContent();
    expect($article->refresh()->category_id)->toBeNull();
});

it('manages tags and lists only used ones publicly', function () {
    actingAsRole('editor', ['tags.view', 'tags.create', 'tags.update', 'tags.delete']);

    $id = $this->postJson('/api/v1/tags', ['name' => 'Budget', 'name_2nd' => 'বাজেট', 'slug' => 'budget'])->assertCreated()->json('data.id');
    $this->postJson('/api/v1/tags', ['name' => 'Unused', 'slug' => 'unused'])->assertCreated();
    $this->postJson('/api/v1/tags', ['name' => 'Dup', 'slug' => 'budget'])->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['slug']]]);
    $this->patchJson("/api/v1/tags/{$id}", ['name' => 'Budgets'])->assertOk()->assertJsonPath('data.name', 'Budgets');
    $this->getJson('/api/v1/tags')->assertOk()->assertJsonCount(2, 'data');

    live(['slug' => 'with-tag'])->tags()->attach($id);
    Article::create(['title' => 'D', 'slug' => 'd'])->tags()->attach(Tag::where('slug', 'unused')->first());

    $this->getJson('/api/v1/public/tags')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', 'budget');

    $this->deleteJson("/api/v1/tags/{$id}")->assertNoContent();
    expect(Article::where('slug', 'with-tag')->first()->tags)->toHaveCount(0);
});

it('manages authors and keeps their articles when one is removed', function () {
    $staff = actingAsRole('editor', ['authors.view', 'authors.create', 'authors.update', 'authors.delete']);

    $id = $this->postJson('/api/v1/authors', ['name' => 'Nusrat', 'name_2nd' => 'নুসরাত', 'slug' => 'nusrat', 'title' => 'Reporter', 'bio' => 'Bio', 'user_id' => $staff->id])
        ->assertCreated()->assertJsonPath('data.user_id', $staff->id)->json('data.id');
    $this->postJson('/api/v1/authors', ['name' => 'Other', 'slug' => 'other', 'user_id' => $staff->id])->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['user_id']]]);
    $this->patchJson("/api/v1/authors/{$id}", ['bio' => 'New bio'])->assertOk()->assertJsonPath('data.bio', 'New bio');

    $article = live(['slug' => 'by-nusrat', 'author_id' => $id]);
    $this->deleteJson("/api/v1/authors/{$id}")->assertNoContent();
    expect($article->refresh()->author_id)->toBeNull();
});

it('publishes author profiles without exposing the staff login', function () {
    $user = User::factory()->create();
    $author = Author::create(['name' => 'Nusrat', 'slug' => 'nusrat', 'bio' => 'Bio', 'user_id' => $user->id]);
    Author::create(['name' => 'No stories', 'slug' => 'quiet']);
    live(['slug' => 'by-nusrat', 'author_id' => $author->id]);

    $this->getJson('/api/v1/public/authors')->assertOk()->assertJsonCount(1, 'data')->assertJsonMissingPath('data.0.user_id');
    $this->getJson('/api/v1/public/authors/nusrat')->assertOk()->assertJsonPath('data.bio', 'Bio')->assertJsonMissingPath('data.user_id');
    $this->getJson('/api/v1/public/authors/missing')->assertNotFound();
});

it('uploads an author photo', function () {
    $author = Author::create(['name' => 'A', 'slug' => 'a']);
    actingAsRole('editor', ['authors.update']);

    $this->post("/api/v1/authors/{$author->id}/image", ['image' => UploadedFile::fake()->image('p.jpg', 400, 400)], ['Accept' => 'application/json'])->assertOk();
    expect($author->refresh()->image)->toMatch('#^authors/[a-z0-9]{32}/original\.jpg$#');

    $this->deleteJson("/api/v1/authors/{$author->id}/image")->assertOk()->assertJsonPath('data.image', null);
});

it('seeds the menu rows idempotently', function () {
    $this->seed(NewsModuleSeeder::class);

    foreach (['articles', 'categories', 'tags', 'authors'] as $module) {
        expect(Menu::where('permission_name', "{$module}.view")->count())->toBe(1);
    }
});

it('seeds demo news that readers can browse, and re-seeding changes nothing', function () {
    config(['locales.supported' => ['en', 'bn'], 'locales.default' => 'en', 'locales.second' => 'bn']);
    $this->seed(SiteNewsSeeder::class);
    $counts = [Article::count(), Category::count(), Tag::count(), Author::count()];

    expect($counts[0])->toBeGreaterThan(10)->and(Category::whereNotNull('parent_id')->count())->toBeGreaterThan(0);
    expect(Article::where('status', 'draft')->count())->toBe(1)
        ->and(Article::where('status', 'in_review')->count())->toBe(1)
        ->and(Article::where('status', 'scheduled')->where('published_at', '>', now())->count())->toBe(1)
        ->and(Article::where('is_breaking', true)->count())->toBeGreaterThan(0);

    $this->getJson('/api/v1/public/articles?lang=bn')->assertOk()->assertJsonCount(12, 'data');
    $this->getJson('/api/v1/public/articles/popular')->assertOk()->assertJsonPath('data.0.slug', 'national-team-wins-series-decider');

    $this->seed(SiteNewsSeeder::class);
    expect([Article::count(), Category::count(), Tag::count(), Author::count()])->toBe($counts);
});
