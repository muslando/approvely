<?php

use App\Enums\ContentStatus;

it('runs the full approval flow over http', function () {
    [$content, $am, $client] = approvalFixture(ContentStatus::Draft);

    $this->actingAs($am)->postJson("/api/contents/{$content->id}/transitions", ['to' => 'in_review'])
        ->assertOk()->assertJsonPath('status', 'in_review')->assertJsonPath('version', 1);

    $this->actingAs($client)->postJson("/api/contents/{$content->id}/transitions", ['to' => 'revision_requested', 'note' => 'Daha kısa'])
        ->assertOk()->assertJsonPath('status', 'revision_requested');

    $this->actingAs($am)->patchJson("/api/contents/{$content->id}", ['body' => 'Kısa metin'])->assertOk();

    $this->actingAs($am)->postJson("/api/contents/{$content->id}/transitions", ['to' => 'in_review'])
        ->assertOk()->assertJsonPath('version', 2);

    $this->actingAs($client)->postJson("/api/contents/{$content->id}/transitions", ['to' => 'approved'])
        ->assertOk()->assertJsonPath('status', 'approved');

    $this->actingAs($am)->postJson("/api/contents/{$content->id}/transitions", ['to' => 'published'])
        ->assertOk()
        ->assertJsonPath('status', 'published')
        ->assertJsonCount(5, 'transitions')
        ->assertJsonPath('transitions.0.to', 'published')
        ->assertJsonPath('transitions.3.note', 'Daha kısa');
});

it('returns 422 invalid_transition for draft to approved', function () {
    [$content, $am] = approvalFixture(ContentStatus::Draft);

    $this->actingAs($am)->postJson("/api/contents/{$content->id}/transitions", ['to' => 'approved'])
        ->assertStatus(422)
        ->assertJsonPath('code', 'invalid_transition');
});

it('returns 403 for a valid transition with the wrong role', function () {
    [$content, $am] = approvalFixture(ContentStatus::InReview);

    $this->actingAs($am)->postJson("/api/contents/{$content->id}/transitions", ['to' => 'approved'])
        ->assertForbidden();
});

it('validates the target status and note length', function () {
    [$content, , $client] = approvalFixture(ContentStatus::InReview);

    $this->actingAs($client)->postJson("/api/contents/{$content->id}/transitions", ['to' => 'archived', 'note' => str_repeat('a', 2001)])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['to', 'note']);
});

it('returns 422 body_required when submitting an empty body', function () {
    [$content, $am] = approvalFixture(ContentStatus::Draft);
    $content->forceFill(['body' => ''])->save();

    $this->actingAs($am)->postJson("/api/contents/{$content->id}/transitions", ['to' => 'in_review'])
        ->assertStatus(422)
        ->assertJsonPath('code', 'body_required');
});

it('exposes allowed_actions per role on the detail', function () {
    [$content, $am, $client] = approvalFixture(ContentStatus::InReview);

    $this->actingAs($client)->getJson("/api/contents/{$content->id}")
        ->assertOk()
        ->assertJsonPath('allowed_actions', [
            ['action' => 'approve', 'to' => 'approved'],
            ['action' => 'request_revision', 'to' => 'revision_requested'],
        ]);

    $this->actingAs($am)->getJson("/api/contents/{$content->id}")
        ->assertOk()
        ->assertJsonPath('allowed_actions', []);
});

it('exposes allowed_actions on the list too (board drag & drop)', function () {
    [$content, $am, $client] = approvalFixture(ContentStatus::InReview);

    $this->actingAs($client)->getJson('/api/contents')
        ->assertOk()
        ->assertJsonPath('data.0.id', $content->id)
        ->assertJsonPath('data.0.allowed_actions', [
            ['action' => 'approve', 'to' => 'approved'],
            ['action' => 'request_revision', 'to' => 'revision_requested'],
        ]);

    $this->actingAs($am)->getJson('/api/contents')
        ->assertOk()
        ->assertJsonPath('data.0.allowed_actions', []);
});
