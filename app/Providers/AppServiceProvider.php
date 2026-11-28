<?php

namespace App\Providers;

use App\Models\ApiKey;
use App\Services\ActorResolver;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(ActorResolver::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::defaultView('partials.pagination');
        Paginator::defaultSimpleView('partials.pagination');

        RateLimiter::for('api-key', function (Request $request): Limit {
            /** @var ApiKey|null $key */
            $key = $request->attributes->get('api_key');

            $identifier = $key !== null
                ? 'api-key:'.$key->id
                : 'api-token:'.hash('sha256', (string) $request->bearerToken());

            return Limit::perMinute((int) config('projecto.api.rate_limit_per_minute', 120))
                ->by($identifier);
        });

        RateLimiter::for('web', function (Request $request): Limit {
            return Limit::perMinute(120)->by(optional($request->user())->id ?: $request->ip());
        });
    }
}
