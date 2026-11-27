<?php

namespace App\Http\Controllers\Api;

use App\Domain\Ai\ContentDrafter;
use App\Domain\Ai\DraftRequest;
use App\Domain\Ai\ImageData;
use App\Domain\Ai\ImageGenerator;
use App\Domain\Ai\ReviseRequest;
use App\Domain\Approval\ContentImages;
use App\Enums\ContentStatus;
use App\Enums\ContentType;
use App\Http\Controllers\Controller;
use App\Http\Requests\AiContentImageRequest;
use App\Http\Requests\AiDraftRequest;
use App\Http\Requests\AiImageRequest;
use App\Http\Requests\AiReviseRequest;
use App\Http\Resources\ContentResource;
use App\Models\Content;
use Illuminate\Http\JsonResponse;

/**
 * Text output is a suggestion only: the editor shows it and the account manager decides
 * whether to apply it. Images are the exception: on a saved content they are stored at once
 * (under the same lock rule as the text), since there is no save button in the preview.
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

    /** Image for a content not saved yet (compose form): returned as a data URL, saved with the content. */
    public function image(AiImageRequest $request): JsonResponse
    {
        $type = ContentType::from($request->validated('type'));
        $prompt = $this->scenePrompt($type, $request->validated());

        return response()->json(['image' => $this->images->generate($type, $prompt), 'prompt' => $prompt]);
    }

    /** Generate and store the image of a saved, editable content. */
    public function contentImage(AiContentImageRequest $request, Content $content, ContentImages $images): ContentResource
    {
        $images->assertEditable($content); // before paying for a generation

        $input = array_filter($request->validated(), fn ($v) => $v !== null && $v !== '');
        $prompt = $this->scenePrompt($content->type, $input + [
            'title' => $content->title, 'body' => $content->body, 'brief' => $content->brief, 'tone' => $content->tone,
        ]);
        $images->attach($content, ImageData::fromDataUrl($this->images->generate($content->type, $prompt)), $prompt);

        return (new ContentResource($content->refresh()->loadMissing(['customer', 'assignee'])))->detailed();
    }

    /**
     * The editor's prompt as is, or a scene description written by the drafter
     * (campaign copy fed verbatim gets drawn into the image as garbled text).
     *
     * @param  array{prompt?: ?string, brief?: ?string, tone?: ?string, title?: ?string, body?: ?string}  $input
     */
    private function scenePrompt(ContentType $type, array $input): string
    {
        return trim((string) ($input['prompt'] ?? '')) ?: $this->drafter->draft(new DraftRequest(
            type: $type,
            brief: (string) ($input['brief'] ?? ''),
            tone: $input['tone'] ?? null,
            title: $input['title'] ?? null,
            imagePrompt: true,
            body: $input['body'] ?? null,
        ))->body;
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
