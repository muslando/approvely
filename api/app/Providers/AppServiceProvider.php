<?php

namespace App\Providers;

use App\Domain\Ai\ContentDrafter;
use App\Domain\Ai\FakeDrafter;
use App\Domain\Ai\GeminiDrafter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(ContentDrafter::class, fn ($app) => match (config('ai.driver')) {
            'gemini' => $app->make(GeminiDrafter::class),
            default => $app->make(FakeDrafter::class),
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Single resources are returned bare; paginated lists keep data/meta/links.
        JsonResource::withoutWrapping();

        RateLimiter::for('ai', fn (Request $request) => Limit::perMinute(10)->by($request->user()?->id ?: $request->ip()));
    }
}
