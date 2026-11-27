<?php

use App\Domain\Ai\AiUnavailableException;
use App\Domain\Ai\ContentDrafter;
use App\Domain\Ai\FakeDrafter;
use App\Domain\Ai\GeminiDrafter;
use App\Domain\Approval\TransitionService;
use App\Enums\ContentStatus;
use App\Models\User;

it('drafts with the fake driver for an account manager', function () {
    $am = User::factory()->accountManager()->create();

    $this->actingAs($am)
        ->postJson('/api/ai/draft', ['type' => 'blog', 'brief' => 'Antalya kış rehberi', 'tone' => 'Samimi'])
        ->assertOk()
        ->assertJsonPath('title', '[Taslak] Antalya kış rehberi')
        ->assertJsonPath('body', 'Blog için taslak: Antalya kış rehberi');
});

it('validates draft input', function () {
    $this->actingAs(User::factory()->accountManager()->create())
        ->postJson('/api/ai/draft', ['type' => 'fax', 'brief' => ''])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['type', 'brief']);
});

it('forbids AI for clients', function () {
    [$content, , $client] = approvalFixture(ContentStatus::InReview);

    $this->actingAs($client)->postJson('/api/ai/draft', ['type' => 'blog', 'brief' => 'x'])->assertForbidden();
    $this->actingAs($client)->postJson("/api/contents/{$content->id}/ai/revise", ['note' => 'x'])->assertForbidden();
});

it('revise uses the last revision note when note is omitted', function () {
    [$content, $am, $client] = approvalFixture(ContentStatus::InReview);
    app(TransitionService::class)->apply($content, ContentStatus::RevisionRequested, $client, 'Tarihi ekleyin');

    $this->actingAs($am)
        ->postJson("/api/contents/{$content->id}/ai/revise", ['body' => 'Eski metin'])
        ->assertOk()
        ->assertJsonPath('body', "Eski metin\n\n[Revizyon uygulandı: Tarihi ekleyin]");
});

it('revise without any note returns 422', function () {
    [$content, $am] = approvalFixture(ContentStatus::Draft);

    $this->actingAs($am)
        ->postJson("/api/contents/{$content->id}/ai/revise", [])
        ->assertStatus(422)
        ->assertJsonPath('code', 'revision_note_missing');
});

it('throttles after 10 requests per minute', function () {
    $am = User::factory()->accountManager()->create();

    foreach (range(1, 10) as $_) {
        $this->actingAs($am)->postJson('/api/ai/draft', ['type' => 'blog', 'brief' => 'x'])->assertOk();
    }

    $this->actingAs($am)->postJson('/api/ai/draft', ['type' => 'blog', 'brief' => 'x'])->assertTooManyRequests();
});

it('returns 503 ai_unavailable when the driver fails', function () {
    $this->app->instance(ContentDrafter::class, new class implements ContentDrafter
    {
        public function draft($r): never
        {
            throw new AiUnavailableException;
        }

        public function revise($r): never
        {
            throw new AiUnavailableException;
        }
    });

    $this->actingAs(User::factory()->accountManager()->create())
        ->postJson('/api/ai/draft', ['type' => 'blog', 'brief' => 'x'])
        ->assertStatus(503)
        ->assertJsonPath('code', 'ai_unavailable');
});

it('binds the driver from config', function () {
    config(['ai.driver' => 'gemini']);
    expect(app(ContentDrafter::class))->toBeInstanceOf(GeminiDrafter::class);

    config(['ai.driver' => 'fake']);
    expect(app(ContentDrafter::class))->toBeInstanceOf(FakeDrafter::class);
});

it('enforces a global daily AI limit when configured', function () {
    config(['ai.daily_limit' => 3]);
    $users = User::factory()->accountManager()->count(2)->create();

    foreach ([0, 1, 0] as $i) {
        $this->actingAs($users[$i])->postJson('/api/ai/draft', ['type' => 'blog', 'brief' => 'x'])->assertOk();
    }

    $this->actingAs($users[1])->postJson('/api/ai/draft', ['type' => 'blog', 'brief' => 'x'])->assertTooManyRequests();
});

it('has no daily AI limit by default', function () {
    config(['ai.daily_limit' => null]);
    $am = User::factory()->accountManager()->create();

    foreach (range(1, 10) as $_) {
        $this->actingAs($am)->postJson('/api/ai/draft', ['type' => 'blog', 'brief' => 'x'])->assertOk();
    }
});

it('removes emoji from a revision suggestion when the client asks', function () {
    [$content, $am] = approvalFixture(ContentStatus::Draft);
    $note = 'Ton daha kurumsal olmalı, emoji kullanmayalım.';

    $this->actingAs($am)
        ->postJson("/api/contents/{$content->id}/ai/revise", ['body' => '🧵🇹🇷👩🏽‍💻1️⃣ 2026 #EgeTekstil', 'note' => $note])
        ->assertOk()
        ->assertJsonPath('body', "2026 #EgeTekstil\n\n[Revizyon uygulandı: {$note}]");
});

it('generates a visual prompt from the current text without a brief', function () {
    $result = $this->actingAs(User::factory()->accountManager()->create())
        ->postJson('/api/ai/draft', ['purpose' => 'image_prompt', 'type' => 'instagram', 'body' => 'Sahilde gün batımı'])
        ->assertOk();

    expect($result->json('body'))->toContain('Instagram', 'Sahilde gün batımı', 'görsel');
});
