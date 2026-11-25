<?php

namespace App\Domain\Ai;

use Illuminate\Support\Str;

/** Deterministic driver for tests and for running without an API key. */
final class FakeDrafter implements ContentDrafter
{
    public function draft(DraftRequest $request): DraftResult
    {
        $title = $request->title ?: Str::limit($request->brief, 40, '');

        return new DraftResult(
            title: "[Taslak] {$title}",
            body: "{$request->type->label()} için taslak: {$request->brief}",
        );
    }

    public function revise(ReviseRequest $request): DraftResult
    {
        return new DraftResult(
            title: null,
            body: "{$request->body}\n\n[Revizyon uygulandı: {$request->note}]",
        );
    }
}
