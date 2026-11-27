<?php

use App\Enums\ContentStatus;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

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
        ->assertJson(fn ($json) => $json->where('image', fn ($v) => str_starts_with($v, 'data:image/svg+xml;base64,')));
});

it('forbids image generation for clients', function () {
    [, , $client] = approvalFixture(ContentStatus::InReview);

    $this->actingAs($client)->postJson('/api/ai/image', ['type' => 'instagram', 'title' => 'x'])->assertForbidden();
});

it('validates image input', function () {
    $am = User::factory()->accountManager()->create();

    $this->actingAs($am)->postJson('/api/ai/image', ['type' => 'fax', 'title' => 'x'])
        ->assertStatus(422)->assertJsonValidationErrors(['type']);
    $this->actingAs($am)->postJson('/api/ai/image', ['type' => 'instagram', 'title' => '', 'body' => ''])
        ->assertStatus(422)->assertJsonValidationErrors(['title']);
});

it('calls cloudflare and returns a jpeg data url', function () {
    useCloudflare();
    Http::fake(['api.cloudflare.com/*' => Http::response(['success' => true, 'result' => ['image' => 'QUJD']])]);

    $this->actingAs(User::factory()->accountManager()->create())
        ->postJson('/api/ai/image', ['type' => 'linkedin', 'title' => 'Spa paketi', 'body' => 'Hafta içi toplantı'])
        ->assertOk()
        ->assertJsonPath('image', 'data:image/jpeg;base64,QUJD');

    Http::assertSent(fn (Request $r) => str_contains($r->url(), '/accounts/acc-1/ai/run/@cf/black-forest-labs/flux-1-schnell')
        && $r->header('Authorization')[0] === 'Bearer cf-token'
        && str_contains($r['prompt'], 'Spa paketi')
        && str_contains($r['prompt'], 'no text'));
});

it('maps cloudflare failures to ai_unavailable', function (Closure $fake) {
    useCloudflare();
    $fake();

    $this->actingAs(User::factory()->accountManager()->create())
        ->postJson('/api/ai/image', ['type' => 'banner', 'title' => 'Kış'])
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
        ->postJson('/api/ai/image', ['type' => 'x', 'title' => 'Kış'])
        ->assertStatus(503);
});
