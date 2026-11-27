<?php

namespace App\Domain\Ai;

use Illuminate\Support\Str;

/** Deterministic driver for tests and for running without an API key. */
final class FakeDrafter implements ContentDrafter
{
    public function draft(DraftRequest $request): DraftResult
    {
        if ($request->imagePrompt) {
            $context = implode("\n", array_filter([$request->title, $request->brief, $request->body, $request->note]));

            return new DraftResult(null, "{$request->type->label()} için şu kampanyayı anlatan bir görsel oluştur:\n{$context}\nAna konuyu öne çıkar, doğal ışık kullan ve başlık için boşluk bırak.");
        }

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
