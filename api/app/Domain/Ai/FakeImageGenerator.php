<?php

namespace App\Domain\Ai;

use App\Enums\ContentType;

/** Deterministic driver for tests and for running without an API key. */
final class FakeImageGenerator implements ImageGenerator
{
    public function generate(ContentType $type, ?string $title, ?string $body): string
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 1200">'
            .'<rect width="1200" height="1200" fill="#fde3d3"/>'
            .'<circle cx="900" cy="900" r="520" fill="#f15a0f"/>'
            .'<circle cx="330" cy="360" r="140" fill="#fef4ee"/>'
            .'</svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
