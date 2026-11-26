<?php

use App\Enums\ContentStatus as S;
use App\Models\Content;
use App\Models\ContentTransition;
use App\Models\Customer;
use App\Models\User;

beforeEach(function () {
    $this->am = User::factory()->accountManager()->create();
    $this->other = User::factory()->accountManager()->create();
    $this->delta = Customer::factory()->create();
    $this->akdeniz = Customer::factory()->create();
    $this->client = User::factory()->client($this->delta)->create();

    $this->mine = Content::factory()->status(S::InReview)->create(['customer_id' => $this->delta->id, 'assignee_id' => $this->am->id]);
    $this->theirs = Content::factory()->status(S::Approved)->create(['customer_id' => $this->akdeniz->id, 'assignee_id' => $this->other->id]);
    $this->draft = Content::factory()->status(S::Draft)->create(['customer_id' => $this->delta->id, 'assignee_id' => $this->am->id]);

    $t = fn (Content $c, ?S $from, S $to, int $minutesAgo) => ContentTransition::factory()->create([
        'content_id' => $c->id, 'from_status' => $from, 'to_status' => $to,
        'user_id' => $this->am->id, 'created_at' => now()->subMinutes($minutesAgo),
    ]);

    $this->created = $t($this->mine, null, S::Draft, 30);
    $this->submitted = $t($this->mine, S::Draft, S::InReview, 20);
    $this->approved = $t($this->theirs, S::InReview, S::Approved, 10);
});

it('returns status changes newest first for an AM', function () {
    $res = $this->actingAs($this->am)->getJson('/api/activity')->assertOk();

    expect(collect($res->json())->pluck('id')->all())->toBe([$this->approved->id, $this->submitted->id])
        ->and($res->json('0.content_title'))->toBe($this->theirs->title)
        ->and($res->json('0.user.name'))->toBe($this->am->name);
});

it('limits to my assigned contents with scope=mine', function () {
    $res = $this->actingAs($this->am)->getJson('/api/activity?scope=mine')->assertOk();

    expect(collect($res->json())->pluck('id')->all())->toBe([$this->submitted->id]);
});

it('only shows a client their own customer', function () {
    $res = $this->actingAs($this->client)->getJson('/api/activity')->assertOk();

    expect(collect($res->json())->pluck('id')->all())->toBe([$this->submitted->id]);
});

it('requires authentication', function () {
    $this->getJson('/api/activity')->assertUnauthorized();
});

it('filters to client decisions with actor=client', function () {
    $decision = ContentTransition::factory()->create([
        'content_id' => $this->mine->id, 'from_status' => S::InReview, 'to_status' => S::RevisionRequested,
        'user_id' => $this->client->id, 'created_at' => now()->subMinutes(5),
    ]);

    $res = $this->actingAs($this->am)->getJson('/api/activity?actor=client')->assertOk();

    expect(collect($res->json())->pluck('id')->all())->toBe([$decision->id]);
});

it('filters to my own actions with actor=me', function () {
    ContentTransition::factory()->create([
        'content_id' => $this->theirs->id, 'from_status' => S::Approved, 'to_status' => S::Published,
        'user_id' => $this->other->id, 'created_at' => now()->subMinutes(5),
    ]);

    $res = $this->actingAs($this->am)->getJson('/api/activity?actor=me')->assertOk();

    expect(collect($res->json())->pluck('id')->all())->toBe([$this->approved->id, $this->submitted->id]);
});

it('includes the customer name', function () {
    $res = $this->actingAs($this->am)->getJson('/api/activity')->assertOk();

    expect($res->json('0.content_customer'))->toBe($this->akdeniz->name);
});
