<?php

use App\Domain\Approval\TransitionService;
use App\Enums\ContentStatus;
use App\Models\Content;
use App\Models\ContentImage;

function mediaImage(Content $content, string $prompt = 'A spa pool.'): ContentImage
{
    $image = ContentImage::store($content, 'JPEG', 'image/jpeg', $prompt);
    $content->forceFill(['image_id' => $image->id])->save();

    return $image;
}

it('lists each content\'s current image for the AM, newest first, without contents that have none', function () {
    [$first, $am] = approvalFixture();
    [$second] = approvalFixture();
    approvalFixture(); // no image
    mediaImage($first, 'old');
    $current = mediaImage($first, 'new');
    $latest = mediaImage($second);

    $this->actingAs($am)->getJson('/api/media')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.id', $latest->id)
        ->assertJsonPath('data.1.id', $current->id)
        ->assertJsonPath('data.1.url', "/api/contents/{$first->id}/images/{$current->id}")
        ->assertJsonPath('data.1.prompt', 'new')
        ->assertJsonPath('data.1.content.title', $first->title)
        ->assertJsonMissingPath('data.0.data');
});

it('shows the client only submitted images of their own customer, without the prompt', function () {
    [$content, $am, $client] = approvalFixture();
    [$foreign, $foreignAm] = approvalFixture();
    [$unsubmitted] = approvalFixture();
    $unsubmitted->update(['customer_id' => $content->customer_id]);
    $service = app(TransitionService::class);

    $submitted = mediaImage($content);
    $service->apply($content, ContentStatus::InReview, $am);
    $service->apply($content->refresh(), ContentStatus::RevisionRequested, $client, 'Görseli değiştirin');
    mediaImage($content->refresh()); // revision in progress: the client keeps the submitted one
    mediaImage($foreign);
    $service->apply($foreign->refresh(), ContentStatus::InReview, $foreignAm);
    mediaImage($unsubmitted); // still a draft

    $this->actingAs($client)->getJson('/api/media')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $submitted->id)
        ->assertJsonPath('data.0.prompt', null);
});

it('filters by customer and channel', function () {
    [$content, $am] = approvalFixture();
    [$other] = approvalFixture();
    mediaImage($content);
    mediaImage($other);

    $this->actingAs($am)->getJson("/api/media?customer_id={$content->customer_id}")
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.content.id', $content->id);
    $this->actingAs($am)->getJson("/api/media?type={$other->type->value}")
        ->assertJsonPath('data.0.content.type', $other->type->value);
});
