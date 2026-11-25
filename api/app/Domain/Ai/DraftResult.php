<?php

namespace App\Domain\Ai;

final readonly class DraftResult
{
    public function __construct(
        public ?string $title,
        public string $body,
    ) {}

    /** @return array{title: ?string, body: string} */
    public function toArray(): array
    {
        return ['title' => $this->title, 'body' => $this->body];
    }
}
