<?php

namespace App\Domain\Approval\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

/** A business rule violation, rendered as 422 with a machine-readable code. */
abstract class DomainRuleException extends RuntimeException
{
    abstract public function code(): string;

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'code' => $this->code(),
        ], 422);
    }
}
