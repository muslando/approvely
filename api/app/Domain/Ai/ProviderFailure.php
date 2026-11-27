<?php

namespace App\Domain\Ai;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;

/** Log context for a failed AI provider call: status and error type only, never the provider's response body. */
final class ProviderFailure
{
    /** @return array{status: int|null, error: string} */
    public static function context(ConnectionException|RequestException $e): array
    {
        return $e instanceof RequestException
            ? ['status' => $e->response->status(), 'error' => 'http_error']
            : ['status' => null, 'error' => 'connection_error'];
    }
}
