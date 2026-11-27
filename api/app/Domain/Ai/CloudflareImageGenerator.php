<?php

namespace App\Domain\Ai;

use App\Enums\ContentType;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/** Cloudflare Workers AI text-to-image (FLUX.1 schnell by default). */
final class CloudflareImageGenerator implements ImageGenerator
{
    private const ENDPOINT = 'https://api.cloudflare.com/client/v4/accounts/%s/ai/run/%s';

    public function generate(ContentType $type, ?string $title, ?string $body): string
    {
        $account = config('ai.cloudflare.account_id');
        $token = config('ai.cloudflare.token');
        if (! $account || ! $token) {
            throw new AiUnavailableException('Cloudflare credentials are not configured.');
        }

        try {
            $response = Http::withToken($token)
                ->timeout((int) config('ai.cloudflare.timeout', 30))
                ->post(sprintf(self::ENDPOINT, $account, config('ai.cloudflare.model')), [
                    'prompt' => $this->prompt($type, $title, $body),
                    'steps' => 4,
                ])
                ->throw();
        } catch (ConnectionException|RequestException $e) {
            Log::warning('Cloudflare image request failed', ['error' => $e->getMessage()]);

            throw new AiUnavailableException('', $e);
        }

        $image = $response->json('result.image');
        if (! is_string($image) || $image === '') {
            throw new AiUnavailableException('Cloudflare returned no image.');
        }

        return 'data:image/jpeg;base64,'.$image;
    }

    /** FLUX follows English instructions best; the Turkish copy is passed as subject matter. */
    private function prompt(ContentType $type, ?string $title, ?string $body): string
    {
        $aspect = match ($type) {
            ContentType::Instagram => 'square 1:1',
            ContentType::Facebook, ContentType::LinkedIn, ContentType::X => 'wide 1.91:1',
            ContentType::Banner => 'wide 1200x628 banner',
            default => 'wide 16:9',
        };

        return implode(' ', array_filter([
            "{$type->label()} marketing visual, {$aspect} composition.",
            $title ? "Subject: {$title}." : null,
            $body ? 'Context: '.Str::limit(Str::squish($body), 300).'.' : null,
            'Photographic, natural light, clean composition, no text, no letters, no logos, no watermark.',
        ]));
    }
}
