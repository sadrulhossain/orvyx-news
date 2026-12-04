<?php

use App\Models\Article;
use App\Models\HomepageSlot;
use Database\Seeders\NewsModuleSeeder;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->seed(NewsModuleSeeder::class);
});

function story(string $slug, string $status = 'published', array $extra = []): Article
{
    return Article::create($extra + [
        'title' => ucfirst($slug), 'slug' => $slug, 'status' => $status,
        'published_at' => in_array($status, ['published', 'scheduled'], true) ? now()->subHour() : null,
    ]);
}

it('seeds the writer, editor and admin roles', function () {
    $roles = Role::query()->whereIn('name', ['writer', 'editor', 'admin'])
        ->with('permissions')->get()->mapWithKeys(fn ($r) => [$r->name => $r->permissions->pluck('name')->all()]);

    expect($roles['writer'])->toContain('articles.create')->not->toContain('articles.publish')->not->toContain('articles.delete')
        ->and($roles['editor'])->toContain('articles.publish', 'homepage.update')
        ->and($roles['admin'])->toContain('articles.publish', 'authors.delete', 'homepage.view');
});

it('lets a writer save drafts and submit for review but not publish', function () {
    actingAsRole('writer');

    $id = $this->postJson('/api/v1/articles', ['title' => 'Draft', 'slug' => 'draft'])->assertCreated()->json('data.id');
    $this->patchJson("/api/v1/articles/{$id}", ['status' => 'in_review'])->assertOk()->assertJsonPath('data.status', 'in_review');
    $this->patchJson("/api/v1/articles/{$id}", ['status' => 'published'])->assertUnprocessable()->assertJsonPath('error.details.status.0', 'You may not publish articles.');
    $this->patchJson("/api/v1/articles/{$id}", ['status' => 'scheduled', 'published_at' => now()->addDay()->toIso8601String()])->assertUnprocessable();
    $this->postJson('/api/v1/articles', ['title' => 'Live', 'slug' => 'live', 'status' => 'published'])->assertUnprocessable();
    $this->deleteJson("/api/v1/articles/{$id}")->assertForbidden();
});

it('stops a writer changing an article that is already live', function () {
    $live = story('already-live');
    actingAsRole('writer');

    $this->patchJson("/api/v1/articles/{$live->id}", ['title' => 'Changed'])->assertForbidden();
    expect($live->fresh()->title)->toBe('Already-live');
});

it('lets an editor publish and schedule', function () {
    actingAsRole('editor');

    $this->postJson('/api/v1/articles', ['title' => 'Now', 'slug' => 'now', 'status' => 'published'])->assertCreated()->assertJsonPath('data.status', 'published');
    $this->postJson('/api/v1/articles', ['title' => 'Later', 'slug' => 'later', 'status' => 'scheduled', 'published_at' => now()->addDay()->toIso8601String()])
        ->assertCreated()->assertJsonPath('data.status', 'scheduled');
});

it('changes the status of several articles at once', function () {
    $a = story('a', 'draft');
    $b = story('b', 'in_review');
    $c = story('c', 'published');
    actingAsRole('editor');

    $this->postJson('/api/v1/articles/bulk-status', ['ids' => [$a->id, $b->id], 'status' => 'published'])
        ->assertOk()->assertJsonPath('data.updated', [$a->id, $b->id])->assertJsonPath('data.skipped', []);
    expect($a->fresh()->status->value)->toBe('published')->and($a->fresh()->published_at)->not->toBeNull();

    $this->postJson('/api/v1/articles/bulk-status', ['ids' => [$c->id], 'status' => 'draft'])->assertOk();
    expect($c->fresh()->status->value)->toBe('draft');

    $this->postJson('/api/v1/articles/bulk-status', ['ids' => [$a->id], 'status' => 'scheduled'])->assertUnprocessable();
    $this->postJson('/api/v1/articles/bulk-status', ['ids' => [], 'status' => 'draft'])->assertUnprocessable();
    $this->postJson('/api/v1/articles/bulk-status', ['ids' => [999999], 'status' => 'draft'])->assertUnprocessable();
});

it('limits bulk changes by what the user may do', function () {
    $draft = story('d', 'draft');
    $live = story('l', 'published');
    actingAsRole('writer');

    $this->postJson('/api/v1/articles/bulk-status', ['ids' => [$draft->id], 'status' => 'published'])->assertUnprocessable();

    $this->postJson('/api/v1/articles/bulk-status', ['ids' => [$draft->id, $live->id], 'status' => 'in_review'])
        ->assertOk()->assertJsonPath('data.updated', [$draft->id])->assertJsonPath('data.skipped', [$live->id]);
    expect($live->fresh()->status->value)->toBe('published');
});

it('refuses bulk changes without the update permission', function () {
    $article = story('x', 'draft');
    actingAsRole('reader', ['articles.view']);

    $this->postJson('/api/v1/articles/bulk-status', ['ids' => [$article->id], 'status' => 'in_review'])->assertForbidden();
});

it('restores a revision and keeps what it replaces', function () {
    $article = story('versions', 'draft', ['title' => 'One', 'body' => '<p>first</p>']);
    $article->update(['title' => 'Two', 'body' => '<p>second</p>']);
    $revision = $article->revisions()->firstOrFail();
    actingAsRole('editor');

    $this->postJson("/api/v1/articles/{$article->id}/revisions/{$revision->id}/restore")
        ->assertOk()->assertJsonPath('data.title', 'One')->assertJsonPath('data.body', '<p>first</p>');

    expect($article->revisions()->count())->toBe(2)
        ->and($article->revisions()->latest('id')->first()->title)->toBe('Two');
});

it('does not restore another article\'s revision or without permission', function () {
    $one = story('one', 'draft');
    $one->update(['title' => 'One b']);
    $two = story('two', 'draft');
    $revision = $one->revisions()->firstOrFail();

    actingAsRole('editor');
    $this->postJson("/api/v1/articles/{$two->id}/revisions/{$revision->id}/restore")->assertNotFound();

    actingAsRole('reader', ['articles.view']);
    $this->postJson("/api/v1/articles/{$one->id}/revisions/{$revision->id}/restore")->assertForbidden();
});

it('fills homepage slots in order and replaces them', function () {
    $a = story('slot-a');
    $b = story('slot-b');
    $c = story('slot-c');
    actingAsRole('editor');

    $this->putJson('/api/v1/homepage-slots/top_stories', ['article_ids' => [$c->id, $a->id, $b->id]])
        ->assertOk()->assertJsonPath('data.key', 'top_stories')
        ->assertJsonPath('data.articles.0.slug', 'slot-c')->assertJsonPath('data.articles.2.slug', 'slot-b');

    $this->putJson('/api/v1/homepage-slots/top_stories', ['article_ids' => [$b->id]])->assertOk();
    expect(HomepageSlot::query()->where('slot', 'top_stories')->count())->toBe(1);

    $keys = collect($this->getJson('/api/v1/homepage-slots')->assertOk()->json('data'))->pluck('key')->all();
    expect($keys)->toBe(['lead', 'top_stories', 'editors_picks']);

    $this->putJson('/api/v1/homepage-slots/top_stories', ['article_ids' => []])->assertOk();
    expect(HomepageSlot::query()->count())->toBe(0);
});

it('validates homepage slots', function () {
    $a = story('v-a');
    $b = story('v-b');
    actingAsRole('editor');

    $this->putJson('/api/v1/homepage-slots/lead', ['article_ids' => [$a->id, $b->id]])->assertUnprocessable();
    $this->putJson('/api/v1/homepage-slots/top_stories', ['article_ids' => [$a->id, $a->id]])->assertUnprocessable();
    $this->putJson('/api/v1/homepage-slots/top_stories', ['article_ids' => [999999]])->assertUnprocessable();
    $this->putJson('/api/v1/homepage-slots/top_stories', [])->assertUnprocessable();
    $this->putJson('/api/v1/homepage-slots/unknown', ['article_ids' => []])->assertNotFound();
});

it('protects the homepage manager with its permissions', function () {
    $this->getJson('/api/v1/homepage-slots')->assertUnauthorized();
    $this->putJson('/api/v1/homepage-slots/lead', ['article_ids' => []])->assertUnauthorized();

    actingAsRole('writer');
    $this->getJson('/api/v1/homepage-slots')->assertForbidden();
    $this->putJson('/api/v1/homepage-slots/lead', ['article_ids' => []])->assertForbidden();
});

it('shows readers only live articles in the homepage slots', function () {
    $live = story('pinned-live');
    $draft = story('pinned-draft', 'draft');
    $future = story('pinned-future', 'scheduled', ['published_at' => now()->addDay()]);
    actingAsRole('editor');
    $this->putJson('/api/v1/homepage-slots/top_stories', ['article_ids' => [$draft->id, $future->id, $live->id]])->assertOk();

    // Editors see everything pinned, readers only what is live.
    expect($this->getJson('/api/v1/homepage-slots')->json('data.1.articles.*.slug'))->toBe(['pinned-draft', 'pinned-future', 'pinned-live']);

    app('auth')->forgetGuards();
    $public = $this->getJson('/api/v1/public/homepage')->assertOk();
    expect($public->json('data.1.articles.*.slug'))->toBe(['pinned-live'])
        ->and($public->json('data.*.key'))->toBe(['lead', 'top_stories', 'editors_picks']);
});

it('drops a deleted article from its slot', function () {
    $a = story('gone');
    HomepageSlot::create(['slot' => 'lead', 'position' => 1, 'article_id' => $a->id]);
    $a->delete();

    expect(HomepageSlot::query()->count())->toBe(0);
});
