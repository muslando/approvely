<?php

use App\Domain\Ai\ImageGenerator;
use App\Enums\ContentStatus;
use App\Models\ContentImage;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

function useCloudflare(?string $token = 'cf-token'): void
{
    config([
        'ai.image_driver' => 'cloudflare',
        'ai.cloudflare.account_id' => 'acc-1',
        'ai.cloudflare.token' => $token,
    ]);
}

it('returns a placeholder image with the fake driver', function () {
    $this->actingAs(User::factory()->accountManager()->create())
        ->postJson('/api/ai/image', ['type' => 'instagram', 'title' => 'Spa paketi'])
        ->assertOk()
        ->assertJson(fn ($json) => $json->where('image', fn ($v) => str_starts_with($v, 'data:image/png;base64,'))->has('prompt'));
});

it('forbids image generation for clients', function () {
    [, , $client] = approvalFixture(ContentStatus::InReview);

    $this->actingAs($client)->postJson('/api/ai/image', ['type' => 'instagram', 'title' => 'x'])->assertForbidden();
});

it('validates image input', function () {
    $am = User::factory()->accountManager()->create();

    $this->actingAs($am)->postJson('/api/ai/image', ['type' => 'fax', 'title' => 'x'])
        ->assertStatus(422)->assertJsonValidationErrors(['type']);
    $this->actingAs($am)->postJson('/api/ai/image', ['type' => 'instagram', 'title' => '', 'body' => '', 'prompt' => ''])
        ->assertStatus(422)->assertJsonValidationErrors(['title']);
});

it('sends JSON models the given prompt with channel dimensions', function () {
    useCloudflare();
    config(['ai.cloudflare.model' => '@cf/leonardo/lucid-origin']);
    Http::fake(['api.cloudflare.com/*' => Http::response(['success' => true, 'result' => ['image' => 'QUJD']])]);

    $this->actingAs(User::factory()->accountManager()->create())
        ->postJson('/api/ai/image', ['type' => 'linkedin', 'title' => 'Spa paketi', 'prompt' => 'A calm hotel spa pool at dusk.'])
        ->assertOk()
        ->assertJsonPath('image', 'data:image/jpeg;base64,QUJD');

    Http::assertSent(fn (Request $r) => str_contains($r->url(), '/accounts/acc-1/ai/run/@cf/leonardo/lucid-origin')
        && $r->header('Authorization')[0] === 'Bearer cf-token'
        && str_starts_with($r['prompt'], 'A calm hotel spa pool at dusk.')
        && str_contains($r['prompt'], 'No text')
        && $r['width'] === 1216 && $r['height'] === 640);
});

it('writes a scene prompt with the drafter when none is given', function () {
    useCloudflare();
    config(['ai.cloudflare.model' => '@cf/leonardo/lucid-origin']);
    Http::fake(['api.cloudflare.com/*' => Http::response(['success' => true, 'result' => ['image' => 'QUJD']])]);

    $this->actingAs(User::factory()->accountManager()->create())
        ->postJson('/api/ai/image', ['type' => 'instagram', 'title' => 'Spa paketi', 'brief' => 'Hafta içi'])
        ->assertOk();

    // FakeDrafter's image prompt carries the title and brief.
    Http::assertSent(fn (Request $r) => str_contains($r['prompt'], 'Spa paketi') && str_contains($r['prompt'], 'Hafta içi')
        && $r['width'] === 1024 && $r['height'] === 1024);
});

it('sends the default FLUX.2 model a multipart request', function () {
    useCloudflare();
    Http::fake(['api.cloudflare.com/*' => Http::response(['success' => true, 'result' => ['image' => 'QUJD']])]);

    $this->actingAs(User::factory()->accountManager()->create())
        ->postJson('/api/ai/image', ['type' => 'banner', 'prompt' => 'Spring terrace.'])
        ->assertOk();

    Http::assertSent(fn (Request $r) => $r->isMultipart() && str_contains($r->url(), 'flux-2-klein-4b'));
});

it('logs only the status of a failed provider call, never its response body', function () {
    useCloudflare();
    Http::fake(['api.cloudflare.com/*' => Http::response(['errors' => [['message' => 'leaked prompt text']]], 500)]);
    Log::spy();

    $this->actingAs(User::factory()->accountManager()->create())
        ->postJson('/api/ai/image', ['type' => 'banner', 'prompt' => 'Winter scene.'])
        ->assertStatus(503);

    Log::shouldHaveReceived('warning')->withArgs(fn (string $message, array $context) => $message === 'Cloudflare image request failed'
        && $context['status'] === 500 && $context['error'] === 'http_error'
        && ! str_contains(json_encode($context), 'leaked prompt text'));
});

it('maps cloudflare failures to ai_unavailable', function (Closure $fake) {
    useCloudflare();
    $fake();

    $this->actingAs(User::factory()->accountManager()->create())
        ->postJson('/api/ai/image', ['type' => 'banner', 'prompt' => 'Winter scene.'])
        ->assertStatus(503)
        ->assertJsonPath('code', 'ai_unavailable');
})->with([
    'bad token' => [fn () => Http::fake(['api.cloudflare.com/*' => Http::response(['success' => false], 401)])],
    'server error' => [fn () => Http::fake(['api.cloudflare.com/*' => Http::response('', 500)])],
    'timeout' => [fn () => Http::fake(fn () => throw new ConnectionException('timeout'))],
    'empty result' => [fn () => Http::fake(['api.cloudflare.com/*' => Http::response(['success' => true, 'result' => []])])],
]);

it('is unavailable when the token is missing', function () {
    useCloudflare(null);

    $this->actingAs(User::factory()->accountManager()->create())
        ->postJson('/api/ai/image', ['type' => 'x', 'prompt' => 'Winter scene.'])
        ->assertStatus(503);
});

it('says the daily quota is used up when cloudflare returns 429', function () {
    useCloudflare();
    Http::fake(['api.cloudflare.com/*' => Http::response(['success' => false, 'errors' => [['message' => 'you have used up your daily free allocation of 10,000 neurons']]], 429)]);

    $this->actingAs(User::factory()->accountManager()->create())
        ->postJson('/api/ai/image', ['type' => 'instagram', 'prompt' => 'Spring terrace.'])
        ->assertStatus(429)
        ->assertJsonPath('code', 'ai_image_quota')
        ->assertJsonPath('message', 'Günlük görsel kotası doldu, yarın tekrar deneyin.');
});

it('asks for a portrait cover for TikTok', function () {
    useCloudflare();
    config(['ai.cloudflare.model' => '@cf/leonardo/lucid-origin']);
    Http::fake(['api.cloudflare.com/*' => Http::response(['success' => true, 'result' => ['image' => 'QUJD']])]);

    $this->actingAs(User::factory()->accountManager()->create())
        ->postJson('/api/ai/image', ['type' => 'tiktok', 'prompt' => 'Trade fair booth.'])
        ->assertOk();

    Http::assertSent(fn (Request $r) => $r['width'] === 720 && $r['height'] === 1280);
});

it('generates and saves an image for an editable content', function () {
    [$content, $am] = approvalFixture();

    $response = $this->actingAs($am)
        ->postJson("/api/contents/{$content->id}/ai/image", ['prompt' => 'A spa pool.'])
        ->assertOk();

    $image = ContentImage::sole();
    expect($content->refresh()->image_id)->toBe($image->id)
        ->and($image->mime)->toBe('image/png')
        ->and($image->prompt)->toBe('A spa pool.');
    $response->assertJsonPath('image_url', "/api/contents/{$content->id}/images/{$image->id}");
});

it('does not generate for a locked content', function () {
    [$content, $am] = approvalFixture(ContentStatus::InReview);
    $generator = Mockery::mock(ImageGenerator::class);
    $generator->shouldNotReceive('generate');
    app()->instance(ImageGenerator::class, $generator);

    $this->actingAs($am)->postJson("/api/contents/{$content->id}/ai/image", ['prompt' => 'x'])
        ->assertStatus(422)->assertJsonPath('code', 'content_locked');
});

it('forbids saving images for clients', function () {
    [$content, , $client] = approvalFixture(ContentStatus::InReview);

    $this->actingAs($client)->postJson("/api/contents/{$content->id}/ai/image", ['prompt' => 'x'])->assertForbidden();
});
