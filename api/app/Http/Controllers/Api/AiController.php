<?php

namespace App\Http\Controllers\Api;

use App\Domain\Ai\ContentDrafter;
use App\Domain\Ai\DraftRequest;
use App\Domain\Ai\ImageGenerator;
use App\Domain\Ai\ReviseRequest;
use App\Enums\ContentStatus;
use App\Enums\ContentType;
use App\Http\Controllers\Controller;
use App\Http\Requests\AiDraftRequest;
use App\Http\Requests\AiImageRequest;
use App\Http\Requests\AiReviseRequest;
use App\Models\Content;
use Illuminate\Http\JsonResponse;

/**
 * AI output is a suggestion only: nothing is persisted here. The editor shows
 * it and the account manager decides whether to apply it.
 */
class AiController extends Controller
{
    public function __construct(
        private readonly ContentDrafter $drafter,
        private readonly ImageGenerator $images,
    ) {}

    public function draft(AiDraftRequest $request): JsonResponse
    {
        return response()->json($this->drafter->draft($request->toDraftRequest())->toArray());
    }

    /**
     * Preview-only image: returned as a data URL, never stored. Without a prompt from the
     * editor, the drafter first writes a scene description (copy fed verbatim gets drawn as text).
     */
    public function image(AiImageRequest $request): JsonResponse
    {
        $type = ContentType::from($request->validated('type'));
        $prompt = trim((string) $request->validated('prompt')) ?: $this->drafter->draft(new DraftRequest(
            type: $type,
            brief: (string) $request->validated('brief'),
            tone: $request->validated('tone'),
            title: $request->validated('title'),
            imagePrompt: true,
            body: $request->validated('body'),
        ))->body;

        return response()->json(['image' => $this->images->generate($type, $prompt)]);
    }

    public function revise(AiReviseRequest $request, Content $content): JsonResponse
    {
        $note = $request->validated('note') ?: $content->transitions()
            ->where('to_status', ContentStatus::RevisionRequested->value)
            ->whereNotNull('note')
            ->value('note');

        if (! $note) {
            return response()->json([
                'message' => 'Uygulanacak bir revizyon notu bulunamadı.',
                'code' => 'revision_note_missing',
            ], 422);
        }

        $result = $this->drafter->revise(new ReviseRequest(
            type: $content->type,
            body: $request->validated('body') ?? (string) $content->body,
            note: $note,
        ));

        $suggestion = $result->toArray();
        if (preg_match('/\b(?:emojisiz|emoji(?:leri|ler|yi)?\s+(?:hiç\s+)?(?:kullanmayalım|kullanma|kullanmayın|kullanılmasın|olmasın|istemiyorum|istemiyoruz|eklemeyin|kaldırın|kaldır|çıkarın))\b/iu', $note)) {
            // Remove whole graphemes so joined emoji, flags and keycaps leave no fragments.
            $clean = preg_replace_callback('/\X/u', static fn ($match) => preg_match(
                '/[\p{Extended_Pictographic}\p{Regional_Indicator}\p{Emoji_Modifier}\x{20E3}]/u',
                $match[0],
            ) ? '' : $match[0], $result->body);
            $suggestion['body'] = trim($clean);
        }

        return response()->json($suggestion);
    }
}
