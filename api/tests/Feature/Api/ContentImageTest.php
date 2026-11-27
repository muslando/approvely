<?php

use App\Domain\Approval\TransitionService;
use App\Enums\ContentStatus;
use App\Models\Content;
use App\Models\ContentImage;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Support\Facades\DB;

function attachImage(Content $content, string $bytes = 'JPEG-A'): ContentImage
{
    $image = ContentImage::store($content, $bytes, 'image/jpeg', 'A spa pool.');
    $content->forceFill(['image_id' => $image->id])->save();

    return $image;
}

it('serves the image bytes with an immutable cache header', function () {
    [$content, $am] = approvalFixture();
    $image = attachImage($content, "\xFF\xD8binary\x00bytes");

    $this->actingAs($am)->getJson("/api/contents/{$content->id}")
        ->assertJsonPath('image_url', "/api/contents/{$content->id}/images/{$image->id}");

    $response = $this->actingAs($am)->get("/api/contents/{$content->id}/images/{$image->id}")->assertOk();
    expect($response->getContent())->toBe("\xFF\xD8binary\x00bytes")
        ->and($response->headers->get('Content-Type'))->toBe('image/jpeg')
        ->and($response->headers->get('Cache-Control'))->toContain('immutable');
});

it('puts the visible image on list rows: current for the AM, submitted for the client', function () {
    [$content, $am, $client] = approvalFixture();
    $submitted = attachImage($content, 'JPEG-A');
    $service = app(TransitionService::class);
    $service->apply($content, ContentStatus::InReview, $am);
    $service->apply($content->refresh(), ContentStatus::RevisionRequested, $client, 'Görseli değiştirin');
    $draft = attachImage($content->refresh(), 'JPEG-B');

    $this->actingAs($am)->getJson('/api/contents')
        ->assertJsonPath('data.0.image_url', "/api/contents/{$content->id}/images/{$draft->id}");
    $this->actingAs($client)->getJson('/api/contents')
        ->assertJsonPath('data.0.image_url', "/api/contents/{$content->id}/images/{$submitted->id}");
});

it('keeps client lists at a fixed number of queries however many rows have images', function () {
    [$content, $am, $client] = approvalFixture();
    $service = app(TransitionService::class);
    $submit = function (Content $row) use ($service, $am) {
        attachImage($row);
        $service->apply($row->refresh(), ContentStatus::InReview, $am);
    };
    $queriesFor = function () use ($client) {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($client)->getJson('/api/contents')->assertOk();

        return count(DB::getQueryLog());
    };

    $submit($content);
    $withOne = $queriesFor();
    Content::factory(4)->create(['customer_id' => $content->customer_id, 'assignee_id' => $am->id])->each($submit);

    expect($queriesFor())->toBe($withOne);
});

it('records the image on each transition', function () {
    [$content, $am] = approvalFixture();
    $image = attachImage($content);

    app(TransitionService::class)->apply($content, ContentStatus::InReview, $am);

    expect($content->transitions()->first()->image_id)->toBe($image->id);
});

it('shows the client the submitted image, not the one in progress', function () {
    [$content, $am, $client] = approvalFixture();
    $submitted = attachImage($content, 'JPEG-A');
    $service = app(TransitionService::class);
    $service->apply($content, ContentStatus::InReview, $am);

    $this->actingAs($client)->get("/api/contents/{$content->id}/images/{$submitted->id}")->assertOk();

    $service->apply($content->refresh(), ContentStatus::RevisionRequested, $client, 'Görseli değiştirin');
    $draft = attachImage($content->refresh(), 'JPEG-B');

    $this->actingAs($client)->getJson("/api/contents/{$content->id}")
        ->assertJsonPath('image_url', "/api/contents/{$content->id}/images/{$submitted->id}");
    $this->actingAs($client)->get("/api/contents/{$content->id}/images/{$draft->id}")->assertNotFound();
    $this->actingAs($am)->getJson("/api/contents/{$content->id}")
        ->assertJsonPath('image_url', "/api/contents/{$content->id}/images/{$draft->id}");
});

it('does not serve another content\'s image', function () {
    [$content, $am] = approvalFixture();
    [$other] = approvalFixture();
    $foreign = attachImage($other);

    $this->actingAs($am)->get("/api/contents/{$content->id}/images/{$foreign->id}")->assertNotFound();
});

it('hides draft images from the client', function () {
    [$content, , $client] = approvalFixture(ContentStatus::InReview);
    $image = attachImage($content);

    // In review, but this image was never part of a submission.
    $this->actingAs($client)->getJson("/api/contents/{$content->id}")->assertJsonPath('image_url', null);
    $this->actingAs($client)->get("/api/contents/{$content->id}/images/{$image->id}")->assertNotFound();
});

it('removes the image of an editable content', function () {
    [$content, $am] = approvalFixture();
    attachImage($content);

    $this->actingAs($am)->deleteJson("/api/contents/{$content->id}/image")
        ->assertOk()->assertJsonPath('image_url', null);
    expect($content->refresh()->image_id)->toBeNull();
});

it('keeps the image of a locked content', function () {
    [$content, $am] = approvalFixture(ContentStatus::InReview);
    attachImage($content);

    $this->actingAs($am)->deleteJson("/api/contents/{$content->id}/image")->assertStatus(422);
    expect($content->refresh()->image_id)->not->toBeNull();
});

function newContentPayload(array $extra = []): array
{
    $am = User::factory()->accountManager()->create();
    $customer = Customer::factory()->create(['account_manager_id' => $am->id]);
    test()->actingAs($am);

    return [...[
        'title' => 'Bahar', 'type' => 'instagram', 'customer_id' => $customer->id,
        'assignee_id' => $am->id, 'due_date' => now()->addWeek()->toDateString(),
    ], ...$extra];
}

const TINY_PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

it('saves an image sent with a new content', function () {
    $payload = newContentPayload(['image' => 'data:image/png;base64,'.TINY_PNG, 'image_prompt' => 'Spring.']);

    $id = $this->postJson('/api/contents', $payload)->assertCreated()->json('id');

    $image = ContentImage::sole();
    expect(Content::find($id)->image_id)->toBe($image->id)
        ->and($image->bytes())->toBe(base64_decode(TINY_PNG))
        ->and($image->prompt)->toBe('Spring.');
});

it('stores the type read from the bytes, not the declared one', function () {
    $this->postJson('/api/contents', newContentPayload(['image' => 'data:image/jpeg;base64,'.TINY_PNG]))->assertCreated();

    expect(ContentImage::sole()->mime)->toBe('image/png');
});

it('rejects unusable images on a new content', function (string $image) {
    $this->postJson('/api/contents', newContentPayload(['image' => $image]))
        ->assertStatus(422)->assertJsonValidationErrors(['image']);
    expect(ContentImage::count())->toBe(0);
})->with([
    'not a data url' => ['https://example.com/a.jpg'],
    'svg' => ['data:image/svg+xml;base64,'.base64_encode('<svg/>')],
    'broken base64' => ['data:image/png;base64,***'],
    'not an image' => ['data:image/png;base64,'.base64_encode('<script>alert(1)</script>')],
    'too large' => ['data:image/png;base64,'.base64_encode(str_repeat('a', 3 * 1024 * 1024 + 1))],
]);
