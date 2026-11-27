<?php

namespace App\Providers;

use App\Domain\Ai\CloudflareImageGenerator;
use App\Domain\Ai\ContentDrafter;
use App\Domain\Ai\FakeDrafter;
use App\Domain\Ai\FakeImageGenerator;
use App\Domain\Ai\GeminiDrafter;
use App\Domain\Ai\ImageGenerator;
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

        $this->app->bind(ImageGenerator::class, fn ($app) => match (config('ai.image_driver')) {
            'cloudflare' => $app->make(CloudflareImageGenerator::class),
            default => $app->make(FakeImageGenerator::class),
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Single resources are returned bare; paginated lists keep data/meta/links.
        JsonResource::withoutWrapping();

        RateLimiter::for('ai', function (Request $request) {
            $limits = [Limit::perMinute(10)->by('ai-user:'.($request->user()?->id ?: $request->ip()))];

            // Production caps total AI calls per day so a public demo cannot drain the free quota.
            if ($daily = config('ai.daily_limit')) {
                $limits[] = Limit::perDay((int) $daily)->by('ai-global')->response(fn () => response()->json([
                    'message' => 'Günlük AI kullanım sınırına ulaşıldı, yarın tekrar deneyin.',
                    'code' => 'ai_daily_limit',
                ], 429));
            }

            return $limits;
        });
    }
}
