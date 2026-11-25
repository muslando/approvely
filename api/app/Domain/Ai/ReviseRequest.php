<?php

namespace App\Domain\Ai;

use App\Enums\ContentType;

final readonly class ReviseRequest
{
    public function __construct(
        public ContentType $type,
        public string $body,
        public string $note,
    ) {}
}
