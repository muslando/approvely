<?php

use App\Domain\Approval\TransitionService;
use App\Enums\ContentStatus;
use App\Models\Customer;

it('shows a client the submitted text, not the AM\'s unsubmitted revision edits', function () {
    [$content, $am, $client] = approvalFixture(ContentStatus::Draft);
    $content->forceFill(['body' => 'Gönderilen metin'])->save();
    $content = app(TransitionService::class)->apply($content, ContentStatus::InReview, $am);
    $content = app(TransitionService::class)->apply($content, ContentStatus::RevisionRequested, $client, 'Kısalt');

    $this->actingAs($am)->patchJson("/api/contents/{$content->id}", ['body' => 'Yarım kalmış düzenleme'])->assertOk();

    $this->actingAs($client)->getJson("/api/contents/{$content->id}")
        ->assertOk()
        ->assertJsonPath('body', 'Gönderilen metin');
    $this->actingAs($client)->getJson('/api/contents')
        ->assertOk()
        ->assertJsonPath('data.0.body', 'Gönderilen metin');
    $this->actingAs($am)->getJson("/api/contents/{$content->id}")
        ->assertJsonPath('body', 'Yarım kalmış düzenleme');
});

it('never sends the draft-era history to a client', function () {
    [$content, $am, $client] = approvalFixture(ContentStatus::Draft);
    $content->forceFill(['body' => 'İlk taslak'])->save();
    app(TransitionService::class)->recordCreation($content, $am);
    $content->forceFill(['body' => 'Gönderilen metin'])->save();
    app(TransitionService::class)->apply($content, ContentStatus::InReview, $am);

    $transitions = $this->actingAs($client)->getJson("/api/contents/{$content->id}")->assertOk()->json('transitions');

    expect(collect($transitions)->pluck('from')->all())->not->toContain(null)
        ->and(json_encode($transitions, JSON_UNESCAPED_UNICODE))->not->toContain('İlk taslak');
});

it('locks the customer once content has left draft', function () {
    [$content, $am] = approvalFixture(ContentStatus::RevisionRequested);
    $other = Customer::factory()->create();

    $this->actingAs($am)->patchJson("/api/contents/{$content->id}", ['customer_id' => $other->id])
        ->assertStatus(422)
        ->assertJsonValidationErrors('customer_id');

    expect($content->fresh()->customer_id)->not->toBe($other->id);
});

it('allows changing the customer while still a draft', function () {
    [$content, $am] = approvalFixture(ContentStatus::Draft);
    $other = Customer::factory()->create();

    $this->actingAs($am)->patchJson("/api/contents/{$content->id}", ['customer_id' => $other->id])
        ->assertOk()
        ->assertJsonPath('customer.id', $other->id);
});

it('hides revision edits when the submitted snapshot is missing', function () {
    [$content, , $client] = approvalFixture(ContentStatus::RevisionRequested);
    $content->update(['body' => 'Unsubmitted edit']);

    $this->actingAs($client)->getJson("/api/contents/{$content->id}")
        ->assertOk()->assertJsonPath('body', null);
});
