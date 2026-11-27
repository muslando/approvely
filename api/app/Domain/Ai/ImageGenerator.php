<?php

namespace App\Domain\Ai;

use App\Enums\ContentType;

/** Provider-agnostic image generation for the content preview. Nothing is stored. */
interface ImageGenerator
{
    /**
     * @param  string  $prompt  Scene description; the channel decides the image size.
     * @return string A data URL the browser can show directly.
     *
     * @throws AiUnavailableException
     */
    public function generate(ContentType $type, string $prompt): string;
}
