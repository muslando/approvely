<?php

namespace App\Domain\Ai;

use App\Enums\ContentType;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Google Gemini (generateContent REST API). */
final class GeminiDrafter implements ContentDrafter
{
    private const ENDPOINT = 'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent';

    public function draft(DraftRequest $request): DraftResult
    {
        $prompt = $this->render('draft', [
            'type' => $request->type->label(),
            'format' => $this->formatRules($request->type),
            'tone' => $request->tone ?: 'Markaya uygun, profesyonel ve sıcak',
            'title' => $request->title ?: '(başlık önerin)',
            'brief' => $request->brief,
        ]);

        return $this->generate($prompt);
    }

    public function revise(ReviseRequest $request): DraftResult
    {
        $prompt = $this->render('revise', [
            'type' => $request->type->label(),
            'format' => $this->formatRules($request->type),
            'body' => $request->body,
            'note' => $request->note,
        ]);

        return $this->generate($prompt);
    }

    private function generate(string $prompt): DraftResult
    {
        $key = config('ai.gemini.key');
        if (! $key) {
            throw new AiUnavailableException('GEMINI_API_KEY is not configured.');
        }

        try {
            $response = Http::withHeaders(['x-goog-api-key' => $key])
                ->timeout((int) config('ai.gemini.timeout', 20))
                ->retry(1, 500, throw: false)
                ->post(sprintf(self::ENDPOINT, config('ai.gemini.model')), [
                    'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
                    'generationConfig' => [
                        'responseMimeType' => 'application/json',
                        'temperature' => 0.7,
                    ],
                ])
                ->throw();
        } catch (ConnectionException|RequestException $e) {
            Log::warning('Gemini request failed', ['error' => $e->getMessage()]);

            throw new AiUnavailableException('Gemini request failed.', $e);
        }

        $text = trim((string) $response->json('candidates.0.content.parts.0.text', ''));
        if ($text === '') {
            throw new AiUnavailableException('Gemini returned an empty answer.');
        }

        return $this->parse($text);
    }

    /** Accepts plain JSON, ```json fenced JSON, or falls back to the raw text as body. */
    private function parse(string $text): DraftResult
    {
        $clean = preg_replace('/^```(?:json)?\s*|\s*```$/u', '', $text);
        $data = json_decode((string) $clean, true);

        if (is_array($data) && isset($data['body']) && is_string($data['body'])) {
            $title = isset($data['title']) && is_string($data['title']) && $data['title'] !== '' ? $data['title'] : null;

            return new DraftResult($title, trim($data['body']));
        }

        return new DraftResult(null, $text);
    }

    /** @param array<string, string> $vars */
    private function render(string $template, array $vars): string
    {
        $prompt = (string) file_get_contents(__DIR__."/prompts/{$template}.md");

        foreach ($vars as $key => $value) {
            $prompt = str_replace('{{'.$key.'}}', $value, $prompt);
        }

        return $prompt;
    }

    private function formatRules(ContentType $type): string
    {
        return match ($type) {
            ContentType::Instagram => 'En fazla 2200 karakter; kısa paragraflar, uygun yerlerde emoji, sonda 3–6 ilgili hashtag.',
            ContentType::Blog => '400–700 kelime; giriş, 2–4 ara başlık (## ile), kısa bir kapanış ve harekete geçirici cümle.',
            ContentType::Email => 'İlk satır "Konu: ..." olsun; ardından selamlama, 2–3 kısa paragraf ve net bir çağrı (CTA).',
            ContentType::Banner => 'En fazla 12 kelimelik vurucu başlık ve bir satırlık alt metin; ikisini ayrı satırlarda yaz.',
            ContentType::VideoScript => '30–60 saniyelik video için sahne sahne senaryo: "Sahne N — Görüntü: ... / Dış ses: ..." formatında.',
        };
    }
}
