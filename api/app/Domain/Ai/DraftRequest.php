<?php

namespace App\Domain\Ai;

use App\Enums\ContentType;

final readonly class DraftRequest
{
    public function __construct(
        public ContentType $type,
        public string $brief,
        public ?string $tone,
        public ?string $title,
    ) {}
}
