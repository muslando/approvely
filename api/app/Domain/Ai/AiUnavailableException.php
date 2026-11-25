<?php

namespace App\Domain\Ai;

use Illuminate\Http\JsonResponse;
use RuntimeException;

class AiUnavailableException extends RuntimeException
{
    public function __construct(string $reason = '', ?\Throwable $previous = null)
    {
        parent::__construct($reason ?: 'AI servisi şu an yanıt veremiyor.', 0, $previous);
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'message' => 'AI şu an yanıt veremiyor, lütfen biraz sonra tekrar deneyin.',
            'code' => 'ai_unavailable',
        ], 503);
    }
}
