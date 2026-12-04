<?php

use App\Jobs\SendRevalidateWebhook;
use App\Models\Article;
use App\Models\ContactMessage;
use App\Models\TeamMember;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config(['portal.revalidate_url' => 'http://portal.test/api/revalidate', 'portal.revalidate_secret' => 'shh']);
});

it('posts a signed webhook with the changed tag when content is saved', function () {
    Http::fake();
    TeamMember::create(['name' => 'N', 'role' => 'R']);

    Http::assertSent(function (Request $request) {
        $timestamp = $request->header('X-Webhook-Timestamp')[0];
        $expected = 'sha256='.hash_hmac('sha256', $timestamp.'.'.$request->body(), 'shh');

        return $request->url() === 'http://portal.test/api/revalidate'
            && $request->method() === 'POST'
            && $request['tags'] === ['team_members']
            && $request->header('X-Webhook-Signature')[0] === $expected;
    });
});

it('fires on update and delete too, tagged per table', function () {
    Http::fake();
    $article = Article::create(['title' => 'T', 'slug' => 't']);
    $article->update(['title' => 'U']);
    $article->delete();

    Http::assertSentCount(3);
    Http::assertSent(fn (Request $request) => $request['tags'] === ['articles']);
});

it('stays quiet without a URL and for non-public data', function () {
    Http::fake();
    config(['portal.revalidate_url' => null]);
    TeamMember::create(['name' => 'N', 'role' => 'R']);
    Http::assertNothingSent();

    config(['portal.revalidate_url' => 'http://portal.test/api/revalidate']);
    ContactMessage::create(['name' => 'J', 'email' => 'j@example.com', 'message' => 'm']);
    Http::assertNothingSent();
});

it('fails the job (so the queue retries) on a non-2xx answer or a missing secret', function () {
    Http::fake(['*' => Http::response('nope', 500)]);
    expect(fn () => (new SendRevalidateWebhook(['team_members']))->handle())->toThrow(RequestException::class);

    config(['portal.revalidate_secret' => null]);
    expect(fn () => (new SendRevalidateWebhook(['team_members']))->handle())->toThrow(RuntimeException::class);
});

it('retries with backoff and is unique per tag set', function () {
    $job = new SendRevalidateWebhook(['team_members', 'articles']);

    expect($job->tries)->toBe(5)
        ->and($job->backoff)->not->toBeEmpty()
        ->and($job->uniqueId())->toBe('team_members,articles');
});
