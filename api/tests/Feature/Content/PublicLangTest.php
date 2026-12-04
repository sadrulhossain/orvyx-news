<?php

use App\Models\Article;
use App\Models\Category;
use App\Models\TeamMember;

beforeEach(function () {
    config(['locales.supported' => ['en', 'bn'], 'locales.default' => 'en', 'locales.second' => 'bn']);
    TeamMember::create(['name' => 'N', 'role' => 'Q', 'role_2nd' => 'প্র', 'bio' => 'A']); // bio_2nd empty
});

it('keeps both languages without ?lang', function () {
    $this->getJson('/api/v1/public/team')
        ->assertOk()
        ->assertJsonPath('data.0.role', 'Q')
        ->assertJsonPath('data.0.role_2nd', 'প্র');
});

it('returns the second language under the base keys for ?lang=<second>', function () {
    $response = $this->getJson('/api/v1/public/team?lang=bn')->assertOk();

    $response->assertJsonPath('data.0.role', 'প্র')
        ->assertJsonPath('data.0.bio', 'A'); // empty twin falls back to the first language
    expect($response->json('data.0'))->not->toHaveKeys(['role_2nd', 'bio_2nd']);
});

it('returns the first language only for ?lang=<default>', function () {
    $response = $this->getJson('/api/v1/public/team?lang=en')->assertOk();

    $response->assertJsonPath('data.0.role', 'Q');
    expect($response->json('data.0'))->not->toHaveKeys(['role_2nd', 'bio_2nd']);
});

it('rejects unsupported languages', function () {
    $response = $this->getJson('/api/v1/public/team?lang=xx')->assertStatus(422);

    expect(array_keys($response->json('error.details')))->toEqual(['lang']);
});

it('localises nested and paginated resources', function () {
    $cat = Category::create(['name' => 'News', 'name_2nd' => 'খবর', 'slug' => 'news']);
    Article::create(['title' => 'T', 'title_2nd' => 'শি', 'slug' => 't', 'status' => 'published', 'category_id' => $cat->id]);

    $this->getJson('/api/v1/public/articles?lang=bn')
        ->assertOk()
        ->assertJsonPath('data.0.title', 'শি')
        ->assertJsonPath('data.0.category.name', 'খবর')
        ->assertJsonMissingPath('data.0.title_2nd')
        ->assertJsonMissingPath('data.0.category.name_2nd')
        ->assertJsonPath('meta.current_page', 1);

    $this->getJson('/api/v1/public/articles/t?lang=bn')->assertOk()->assertJsonPath('data.title', 'শি');
});
