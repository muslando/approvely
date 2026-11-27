<?php

namespace App\Domain\Ai;

use App\Enums\ContentType;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Cloudflare Workers AI text-to-image. The model is configurable; models differ in input:
 * FLUX.2 takes multipart form data, FLUX.1 schnell has a fixed square size, the rest take JSON with a size.
 */
final class CloudflareImageGenerator implements ImageGenerator
{
    private const ENDPOINT = 'https://api.cloudflare.com/client/v4/accounts/%s/ai/run/%s';

    /** Models tend to draw the campaign copy as garbled letters unless told not to. */
    private const NO_TEXT = ' No text, no letters, no logos, no watermark.';

    public function generate(ContentType $type, string $prompt): string
    {
        $account = config('ai.cloudflare.account_id');
        $token = config('ai.cloudflare.token');
        if (! $account || ! $token) {
            throw new AiUnavailableException('Cloudflare credentials are not configured.');
        }

        $model = (string) config('ai.cloudflare.model');
        $http = Http::withToken($token)->timeout((int) config('ai.cloudflare.timeout', 60));

        try {
            $response = $this->send($http, sprintf(self::ENDPOINT, $account, $model), $model, $type, rtrim($prompt).self::NO_TEXT)->throw();
        } catch (ConnectionException|RequestException $e) {
            Log::warning('Cloudflare image request failed', ['model' => $model, ...ProviderFailure::context($e)]);

            if ($e instanceof RequestException && $e->response->status() === 429) {
                throw new AiQuotaExceededException('Cloudflare image quota used up.', $e);
            }

            throw new AiUnavailableException('', $e);
        }

        $image = $response->json('result.image');
        if (! is_string($image) || $image === '') {
            throw new AiUnavailableException('Cloudflare returned no image.');
        }

        return 'data:image/jpeg;base64,'.$image;
    }

    private function send(PendingRequest $http, string $url, string $model, ContentType $type, string $prompt): Response
    {
        [$width, $height] = $this->size($type);

        if (str_contains($model, 'flux-2')) {
            return $http->asMultipart()->post($url, [
                ['name' => 'prompt', 'contents' => $prompt],
                ['name' => 'width', 'contents' => (string) $width],
                ['name' => 'height', 'contents' => (string) $height],
            ]);
        }

        if (str_contains($model, 'flux-1-schnell')) {
            return $http->post($url, ['prompt' => $prompt, 'steps' => 4]);
        }

        return $http->post($url, ['prompt' => $prompt, 'width' => $width, 'height' => $height]);
    }

    /** @return array{int, int} Width and height matching the preview slot, multiples of 16. */
    private function size(ContentType $type): array
    {
        return match ($type) {
            ContentType::Instagram => [1024, 1024],
            ContentType::Facebook, ContentType::LinkedIn, ContentType::X, ContentType::Banner => [1216, 640],
            ContentType::TikTok => [720, 1280],
            default => [1280, 720],
        };
    }
}
