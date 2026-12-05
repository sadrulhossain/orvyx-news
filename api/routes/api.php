<?php

use App\Http\Controllers\Api\V1\AdSlotController;
use App\Http\Controllers\Api\V1\ArticleController;
use App\Http\Controllers\Api\V1\ArticleImageController;
use App\Http\Controllers\Api\V1\AuthorController;
use App\Http\Controllers\Api\V1\AuthorImageController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\CommentController;
use App\Http\Controllers\Api\V1\ContactController;
use App\Http\Controllers\Api\V1\ContactMessageController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\GalleryItemController;
use App\Http\Controllers\Api\V1\GalleryItemImageController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\HomepageController;
use App\Http\Controllers\Api\V1\LocalesController;
use App\Http\Controllers\Api\V1\LogoutController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\MeMenusController;
use App\Http\Controllers\Api\V1\MenuController;
use App\Http\Controllers\Api\V1\NewsletterController;
use App\Http\Controllers\Api\V1\PermissionController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\SectionController;
use App\Http\Controllers\Api\V1\SectionImageController;
use App\Http\Controllers\Api\V1\SectionPanelController;
use App\Http\Controllers\Api\V1\SettingController;
use App\Http\Controllers\Api\V1\SettingImageController;
use App\Http\Controllers\Api\V1\TagController;
use App\Http\Controllers\Api\V1\TeamMemberController;
use App\Http\Controllers\Api\V1\TeamMemberImageController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Middleware\LocalizePublicResponse;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('health', HealthController::class);
    Route::get('meta/locales', LocalesController::class);

    // Public content (visible rows only). `?lang=` collapses bilingual pairs into one language.
    Route::middleware(LocalizePublicResponse::class)->group(function (): void {
        Route::get('public/settings', [SettingController::class, 'publicShow']);
        Route::get('public/sections', [SectionController::class, 'publicIndex']);
        Route::get('public/team', [TeamMemberController::class, 'publicIndex']);
        Route::get('public/gallery', [GalleryItemController::class, 'publicIndex']);
        Route::get('public/categories', [CategoryController::class, 'publicIndex']);
        Route::get('public/articles', [ArticleController::class, 'publicIndex']);
        Route::get('public/articles/popular', [ArticleController::class, 'publicPopular']);
        Route::get('public/articles/search', [ArticleController::class, 'publicSearch']);
        Route::get('public/articles/{slug}', [ArticleController::class, 'publicShow']);
        Route::get('public/homepage', [HomepageController::class, 'publicShow']);
        Route::get('public/tags', [TagController::class, 'publicIndex']);
        Route::get('public/authors', [AuthorController::class, 'publicIndex']);
        Route::get('public/authors/{slug}', [AuthorController::class, 'publicShow']);
        Route::get('public/articles/{slug}/comments', [CommentController::class, 'publicIndex']);
        Route::get('public/ads', [AdSlotController::class, 'publicIndex']);
    });

    // Contact form: captcha first, then the throttled submit.
    Route::get('public/captcha', [ContactController::class, 'captcha'])->middleware('throttle:30,1');
    Route::post('contact', [ContactController::class, 'store'])->middleware('throttle:contact');
    Route::post('newsletter', [NewsletterController::class, 'store'])->middleware('throttle:newsletter');
    Route::post('articles/{slug}/comments', [CommentController::class, 'store'])->middleware('throttle:comments');

    // Authenticated routes. Module routes add ->middleware('can:<permission>').
    Route::middleware('auth:api')->group(function (): void {
        Route::get('me', MeController::class);
        Route::get('me/menus', MeMenusController::class);
        Route::patch('me', [ProfileController::class, 'update']);
        Route::post('logout', LogoutController::class);
        Route::get('dashboard', DashboardController::class)->middleware('can:dashboard.view');

        // Content (edit-only: seeded rows, no create/delete)
        // Single-section screens (hero, about): permissions <key>.view / <key>.update.
        foreach (['hero', 'about'] as $key) {
            Route::get($key, [SectionPanelController::class, 'show'])->defaults('key', $key)->middleware("can:{$key}.view");
            Route::patch($key, [SectionPanelController::class, 'update'])->defaults('key', $key)->middleware("can:{$key}.update");
            Route::post("{$key}/image", [SectionPanelController::class, 'storeImage'])->defaults('key', $key)->middleware("can:{$key}.update");
            Route::delete("{$key}/image", [SectionPanelController::class, 'destroyImage'])->defaults('key', $key)->middleware("can:{$key}.update");
        }
        Route::post('settings/logo', [SettingImageController::class, 'storeLogo']);
        Route::delete('settings/logo', [SettingImageController::class, 'destroyLogo']);
        Route::post('settings/favicon', [SettingImageController::class, 'storeFavicon']);
        Route::delete('settings/favicon', [SettingImageController::class, 'destroyFavicon']);
        Route::apiSingleton('settings', SettingController::class);
        Route::put('sections/reorder', [SectionController::class, 'reorder']);
        Route::apiResource('sections', SectionController::class)->only(['index', 'show', 'update']);
        Route::post('sections/{section}/image', [SectionImageController::class, 'store']);
        Route::delete('sections/{section}/image', [SectionImageController::class, 'destroy']);

        // Access: users, roles (+ the permission list for the matrix), menu tree
        Route::apiResource('users', UserController::class);
        Route::apiResource('roles', RoleController::class);
        Route::get('permissions', PermissionController::class)->middleware('can:roles.view');
        Route::put('menus/reorder', [MenuController::class, 'reorder']);
        Route::get('menus', [MenuController::class, 'index']);
        Route::patch('menus/{menu}', [MenuController::class, 'update']);

        // Content lists (full CRUD)
        Route::apiResource('team', TeamMemberController::class)->parameters(['team' => 'team_member']);
        Route::post('team/{team_member}/image', [TeamMemberImageController::class, 'store']);
        Route::delete('team/{team_member}/image', [TeamMemberImageController::class, 'destroy']);

        Route::apiResource('gallery', GalleryItemController::class)->parameters(['gallery' => 'gallery_item']);
        Route::post('gallery/{gallery_item}/image', [GalleryItemImageController::class, 'store']);
        Route::delete('gallery/{gallery_item}/image', [GalleryItemImageController::class, 'destroy']);

        // Blog
        Route::apiResource('categories', CategoryController::class);
        Route::post('articles/bulk-status', [ArticleController::class, 'bulkStatus']);
        Route::apiResource('articles', ArticleController::class);
        Route::post('articles/{article}/revisions/{revision}/restore', [ArticleController::class, 'restoreRevision'])->scopeBindings();
        Route::get('homepage-slots', [HomepageController::class, 'index']);
        Route::put('homepage-slots/{slot}', [HomepageController::class, 'update']);
        Route::get('articles/{article}/revisions', [ArticleController::class, 'revisions']);
        Route::post('articles/{article}/image', [ArticleImageController::class, 'store']);
        Route::delete('articles/{article}/image', [ArticleImageController::class, 'destroy']);
        Route::apiResource('tags', TagController::class);
        Route::apiResource('authors', AuthorController::class);
        Route::post('authors/{author}/image', [AuthorImageController::class, 'store']);
        Route::delete('authors/{author}/image', [AuthorImageController::class, 'destroy']);

        // Audience: comment moderation, newsletter list + CSV, advertisement slots (edit-only)
        Route::apiResource('comments', CommentController::class)->only(['index', 'show', 'update', 'destroy']);
        Route::get('newsletter-subscribers/export', [NewsletterController::class, 'export']);
        Route::apiResource('newsletter-subscribers', NewsletterController::class)->only(['index', 'destroy'])->parameters(['newsletter-subscribers' => 'newsletter_subscriber']);
        Route::apiResource('ads', AdSlotController::class)->only(['index', 'show', 'update'])->parameters(['ads' => 'ad_slot']);

        // Contact inbox (no create/delete)
        Route::apiResource('contact-messages', ContactMessageController::class)
            ->only(['index', 'show'])->parameters(['contact-messages' => 'contact_message']);
        Route::post('contact-messages/{contact_message}/read', [ContactMessageController::class, 'markRead']);
    });
});
