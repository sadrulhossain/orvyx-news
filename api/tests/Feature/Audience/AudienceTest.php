<?php

use App\Enums\ArticleStatus;
use App\Models\AdSlot;
use App\Models\Article;
use App\Models\Comment;
use App\Models\Menu;
use App\Models\NewsletterSubscriber;
use Database\Seeders\AudienceModuleSeeder;

beforeEach(function () {
    $this->solved = function () {
        $data = $this->getJson('/api/v1/public/captcha')->assertOk()->json('data');
        [$a, $b] = explode(' + ', $data['question']);

        return ['captcha_id' => $data['id'], 'captcha_answer' => (int) $a + (int) $b];
    };
    $this->article = fn (array $o = []) => Article::query()->create($o + ['title' => 'Story', 'slug' => 'story-'.uniqid(), 'status' => ArticleStatus::Published]);
});

// ---- newsletter ----

it('signs a reader up once and answers the same for a repeat', function () {
    $this->postJson('/api/v1/newsletter', ['email' => 'Reader@Example.com'] + ($this->solved)())->assertCreated()->assertExactJson(['data' => ['received' => true]]);
    $this->postJson('/api/v1/newsletter', ['email' => 'reader@example.com', 'locale' => 'en'] + ($this->solved)())->assertCreated();

    expect(NewsletterSubscriber::count())->toBe(1)->and(NewsletterSubscriber::first()->email)->toBe('reader@example.com');
});

it('refuses a newsletter signup with a bad email, wrong captcha or honeypot', function () {
    $bad = $this->postJson('/api/v1/newsletter', ['email' => 'nope'] + ($this->solved)())->assertStatus(422);
    expect(array_keys($bad->json('error.details')))->toEqual(['email']);

    $form = ['email' => 'a@example.com'] + ($this->solved)();
    $form['captcha_answer']++;
    $this->postJson('/api/v1/newsletter', $form)->assertStatus(422);

    $this->postJson('/api/v1/newsletter', ['email' => 'a@example.com', 'website' => 'x'] + ($this->solved)())->assertStatus(422);
    expect(NewsletterSubscriber::count())->toBe(0);
});

it('guards the subscriber list and export', function () {
    $this->getJson('/api/v1/newsletter-subscribers')->assertUnauthorized();
    $this->getJson('/api/v1/newsletter-subscribers/export')->assertUnauthorized();

    actingAsRole('nobody');
    $this->getJson('/api/v1/newsletter-subscribers')->assertForbidden();
    $this->getJson('/api/v1/newsletter-subscribers/export')->assertForbidden();
});

it('lists, searches, exports as safe CSV and deletes subscribers', function () {
    actingAsRole('desk', ['newsletter.view', 'newsletter.export', 'newsletter.delete']);
    NewsletterSubscriber::create(['email' => 'one@example.com', 'locale' => 'en']);
    $evil = NewsletterSubscriber::create(['email' => '=cmd@example.com']);

    $this->getJson('/api/v1/newsletter-subscribers')->assertOk()->assertJsonCount(2, 'data');
    $this->getJson('/api/v1/newsletter-subscribers?q=one')->assertOk()->assertJsonCount(1, 'data');

    $csv = $this->get('/api/v1/newsletter-subscribers/export')->assertOk()->streamedContent();
    expect($csv)->toContain('email,locale,subscribed_at')->toContain('one@example.com')->toContain("'=cmd@example.com")->not->toContain("\n=cmd");

    $this->deleteJson("/api/v1/newsletter-subscribers/{$evil->id}")->assertNoContent();
    expect(NewsletterSubscriber::count())->toBe(1);
});

// ---- comments ----

it('stores a comment as pending and hides it until approved', function () {
    $article = ($this->article)();

    $this->postJson("/api/v1/articles/{$article->slug}/comments", ['name' => 'Ann', 'email' => 'ann@example.com', 'body' => 'Nice piece'] + ($this->solved)())
        ->assertCreated()->assertExactJson(['data' => ['received' => true]]);

    $this->getJson("/api/v1/public/articles/{$article->slug}/comments")->assertOk()->assertJsonCount(0, 'data');

    $comment = Comment::first();
    $comment->update(['status' => 'approved']);

    $res = $this->getJson("/api/v1/public/articles/{$article->slug}/comments")->assertOk()->assertJsonCount(1, 'data');
    expect($res->json('data.0'))->toHaveKeys(['id', 'name', 'body', 'created_at'])->not->toHaveKey('email');
});

it('refuses comments on drafts, with a bad captcha, honeypot or missing fields', function () {
    $draft = ($this->article)(['status' => ArticleStatus::Draft]);
    $this->postJson("/api/v1/articles/{$draft->slug}/comments", ['name' => 'A', 'email' => 'a@example.com', 'body' => 'hello'] + ($this->solved)())->assertNotFound();
    $this->getJson("/api/v1/public/articles/{$draft->slug}/comments")->assertNotFound();

    $live = ($this->article)();
    $url = "/api/v1/articles/{$live->slug}/comments";
    $res = $this->postJson($url, ['name' => '', 'email' => 'x', 'body' => ''] + ($this->solved)())->assertStatus(422);
    expect(array_keys($res->json('error.details')))->toEqualCanonicalizing(['name', 'email', 'body']);

    $form = ['name' => 'A', 'email' => 'a@example.com', 'body' => 'hello'] + ($this->solved)();
    $form['captcha_answer']++;
    $this->postJson($url, $form)->assertStatus(422);
    $this->postJson($url, ['name' => 'A', 'email' => 'a@example.com', 'body' => 'hello', 'website' => 'x'] + ($this->solved)())->assertStatus(422);
    expect(Comment::count())->toBe(0);
});

it('guards and runs comment moderation', function () {
    $comment = ($this->article)()->comments()->create(['name' => 'A', 'email' => 'a@example.com', 'body' => 'hi', 'status' => 'pending']);

    $this->getJson('/api/v1/comments')->assertUnauthorized();
    actingAsRole('nobody');
    $this->getJson('/api/v1/comments')->assertForbidden();
    $this->patchJson("/api/v1/comments/{$comment->id}", ['status' => 'approved'])->assertForbidden();
    $this->deleteJson("/api/v1/comments/{$comment->id}")->assertForbidden();

    actingAsRole('mod', ['comments.view', 'comments.update', 'comments.delete']);
    $this->getJson('/api/v1/comments?status=pending')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.email', 'a@example.com');
    $this->getJson('/api/v1/comments?status=approved')->assertOk()->assertJsonCount(0, 'data');
    $this->patchJson("/api/v1/comments/{$comment->id}", ['status' => 'bogus'])->assertStatus(422);
    $this->patchJson("/api/v1/comments/{$comment->id}", ['status' => 'approved'])->assertOk()->assertJsonPath('data.status', 'approved');
    $this->deleteJson("/api/v1/comments/{$comment->id}")->assertNoContent();
    expect(Comment::count())->toBe(0);
});

// ---- ads ----

it('serves only active ads that have an image, and lets editors change them', function () {
    $this->seed(AudienceModuleSeeder::class);
    $this->seed(AudienceModuleSeeder::class);
    expect(AdSlot::count())->toBe(count(AdSlot::KEYS));

    $this->getJson('/api/v1/public/ads')->assertOk()->assertJsonCount(0, 'data');
    $this->getJson('/api/v1/ads')->assertUnauthorized();

    $slot = AdSlot::where('key', 'sidebar')->first();
    actingAsRole('nobody');
    $this->patchJson("/api/v1/ads/{$slot->id}", ['is_active' => true])->assertForbidden();

    actingAsRole('ads', ['ads.view', 'ads.update']);
    $this->patchJson("/api/v1/ads/{$slot->id}", ['image_url' => 'javascript:alert(1)'])->assertStatus(422);
    $this->patchJson("/api/v1/ads/{$slot->id}", ['image_url' => 'https://cdn.example.com/a.png', 'link_url' => 'https://example.com', 'alt' => 'Promo', 'is_active' => true])->assertOk();
    $this->getJson('/api/v1/ads')->assertOk()->assertJsonCount(count(AdSlot::KEYS), 'data');

    $public = $this->getJson('/api/v1/public/ads')->assertOk()->assertJsonCount(1, 'data');
    expect($public->json('data.0.key'))->toBe('sidebar');
});

it('seeds the audience module idempotently', function () {
    $this->seed(AudienceModuleSeeder::class);
    $this->seed(AudienceModuleSeeder::class);

    expect(Menu::where('path', '/comments')->count())->toBe(1)->and(Menu::where('path', '/newsletter')->count())->toBe(1);
});
