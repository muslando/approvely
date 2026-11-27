<?php

namespace App\Domain\Ai;

use App\Enums\ContentType;

/** Deterministic driver for tests and for running without an API key: a small PNG (peach with an orange circle). */
final class FakeImageGenerator implements ImageGenerator
{
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAEAAAABACAIAAAAlC+aJAAAAn0lEQVR42u3ZwQmAQAxE0enA/mzbEqzAAgQPgoiwEGEhmd0PKeC/YxKd+2Y9AgAAAAAAAAAAAAAAAAAAkwCOdYlPLcCv9DhDZbuDErnUtwxySW8xZFf/Mcix/m2Qaf1jkG/9PbKu7wbIqgeQXd8BkFsPwB2QXj83oEI9AAAAAAAAAAAAAADsAwBY6gFwmeO4aw6w/w+M8KEZ4UeW8qW8AL5QrAfDNg+5AAAAAElFTkSuQmCC';

    public function generate(ContentType $type, string $prompt): string
    {
        return 'data:image/png;base64,'.self::PNG;
    }
}
