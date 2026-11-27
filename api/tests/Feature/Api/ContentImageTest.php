<?php

use App\Domain\Approval\TransitionService;
use App\Enums\ContentStatus;
use App\Models\Content;
use App\Models\ContentImage;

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

it('keeps image_url off lists so they stay one query per page', function () {
    [$content, $am] = approvalFixture();
    attachImage($content);

    $this->actingAs($am)->getJson('/api/contents')->assertJsonMissingPath('data.0.image_url');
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
