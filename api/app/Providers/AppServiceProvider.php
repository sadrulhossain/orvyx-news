<?php

namespace App\Providers;

use App\Models\AdSlot;
use App\Models\Article;
use App\Models\Author;
use App\Models\Category;
use App\Models\GalleryItem;
use App\Models\OAuthClient;
use App\Models\Section;
use App\Models\Setting;
use App\Models\Tag;
use App\Models\TeamMember;
use App\Models\User;
use App\Observers\ContentObserver;
use App\Policies\RolePolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Passport::useClientModel(OAuthClient::class);
        // Only the first-party admin client exists and it skips consent, so there is no consent screen to show.
        Passport::authorizationView(fn () => abort(403, 'Only first-party clients are supported.'));
        Passport::tokensExpireIn(now()->addHour());
        Passport::refreshTokensExpireIn(now()->addDays(30));

        // Public content changes -> queued signed webhook so the portal revalidates its cache.
        foreach ([
            AdSlot::class, Article::class, Author::class, Category::class, GalleryItem::class, Section::class,
            Setting::class, Tag::class, TeamMember::class,
        ] as $model) {
            $model::observe(ContentObserver::class);
        }

        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(10)->by($request->ip().'|'.strtolower((string) $request->input('email'))));
        RateLimiter::for('contact', fn (Request $request) => Limit::perMinute(config('contact.per_minute'))->by($request->ip()));
        RateLimiter::for('newsletter', fn (Request $request) => Limit::perMinute(config('contact.per_minute'))->by($request->ip()));
        RateLimiter::for('comments', fn (Request $request) => Limit::perMinute(config('contact.per_minute'))->by($request->ip()));

        Gate::policy(Role::class, RolePolicy::class);

        // Superadmin passes every gate check (permissions, policies, can: middleware).
        Gate::before(fn (User $user) => $user->isSuperadmin() ? true : null);
    }
}
