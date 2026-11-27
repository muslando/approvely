<?php

namespace App\Domain\Ai;

use Illuminate\Http\JsonResponse;

/** The image provider's quota is used up (Cloudflare's free tier resets daily at 00:00 UTC). */
class AiQuotaExceededException extends AiUnavailableException
{
    public function render(): JsonResponse
    {
        return response()->json([
            'message' => 'Günlük görsel kotası doldu, yarın tekrar deneyin.',
            'code' => 'ai_image_quota',
        ], 429);
    }
}
