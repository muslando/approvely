<?php

use App\Domain\Ai\AiUnavailableException;
use App\Domain\Ai\DraftRequest;
use App\Domain\Ai\GeminiDrafter;
use App\Domain\Ai\ReviseRequest;
use App\Enums\ContentType;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

function geminiReply(string $text): array
{
    return ['candidates' => [['content' => ['parts' => [['text' => $text]]]]]];
}

beforeEach(function () {
    config(['ai.gemini.key' => 'test-key', 'ai.gemini.models' => ['test-model']]);
});

it('sends the brief and parses a json answer', function () {
    Http::fake(['generativelanguage.googleapis.com/*' => Http::response(geminiReply('{"title":"Kış","body":"Metin"}'))]);

    $result = app(GeminiDrafter::class)->draft(new DraftRequest(ContentType::Instagram, 'Kış kampanyası', 'Samimi', null));

    expect($result->title)->toBe('Kış')->and($result->body)->toBe('Metin');
    Http::assertSent(fn (Request $r) => str_contains($r->url(), 'models/test-model:generateContent')
        && $r->header('x-goog-api-key')[0] === 'test-key'
        && str_contains(json_encode($r->data(), JSON_UNESCAPED_UNICODE), 'Kış kampanyası'));
});

it('parses fenced json from gemini', function () {
    Http::fake(['*' => Http::response(geminiReply("```json\n{\"title\":\"T\",\"body\":\"B\"}\n```"))]);

    $result = app(GeminiDrafter::class)->draft(new DraftRequest(ContentType::Blog, 'brief', null, null));

    expect($result->title)->toBe('T')->and($result->body)->toBe('B');
});

it('falls back to raw text when json is invalid', function () {
    Http::fake(['*' => Http::response(geminiReply('Sadece düz metin geldi.'))]);

    $result = app(GeminiDrafter::class)->revise(new ReviseRequest(ContentType::Blog, 'eski', 'kısalt'));

    expect($result->title)->toBeNull()->and($result->body)->toBe('Sadece düz metin geldi.');
});

it('throws AiUnavailableException on server error', function () {
    Http::fake(['*' => Http::response(['error' => 'boom'], 500)]);

    app(GeminiDrafter::class)->draft(new DraftRequest(ContentType::Blog, 'brief', null, null));
})->throws(AiUnavailableException::class);

it('throws AiUnavailableException on timeout', function () {
    Http::fake(fn () => throw new ConnectionException('timed out'));

    app(GeminiDrafter::class)->draft(new DraftRequest(ContentType::Blog, 'brief', null, null));
})->throws(AiUnavailableException::class);

it('throws AiUnavailableException when no key is configured', function () {
    config(['ai.gemini.key' => null]);
    Http::fake();

    app(GeminiDrafter::class)->draft(new DraftRequest(ContentType::Blog, 'brief', null, null));
})->throws(AiUnavailableException::class);

it('falls back to the next model when the first one is overloaded', function () {
    config(['ai.gemini.models' => ['busy-model', 'spare-model']]);
    Http::fake([
        '*busy-model*' => Http::response(['error' => ['message' => 'high demand']], 503),
        '*spare-model*' => Http::response(geminiReply('{"body":"Yedekten"}')),
    ]);

    $result = app(GeminiDrafter::class)->revise(new ReviseRequest(ContentType::Blog, 'eski', 'kısalt'));

    expect($result->body)->toBe('Yedekten');
});

it('does not fall back on client errors such as a bad key', function () {
    config(['ai.gemini.models' => ['first', 'second']]);
    Http::fake(['*' => Http::response(['error' => ['message' => 'API key not valid']], 400)]);

    expect(fn () => app(GeminiDrafter::class)->draft(new DraftRequest(ContentType::Blog, 'b', null, null)))
        ->toThrow(AiUnavailableException::class);
    Http::assertSentCount(1);
});
