<?php

namespace App\Domain\Ai;

/** Provider-agnostic text generation used by the content editor. */
interface ContentDrafter
{
    /** @throws AiUnavailableException */
    public function draft(DraftRequest $request): DraftResult;

    /** @throws AiUnavailableException */
    public function revise(ReviseRequest $request): DraftResult;
}
