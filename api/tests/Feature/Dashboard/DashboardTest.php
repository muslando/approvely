<?php

use App\Enums\ContentStatus as S;
use App\Models\Content;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Support\Carbon;

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-11-27 10:00', 'Europe/Istanbul'));

    $this->am = User::factory()->accountManager()->create();
    $this->other = User::factory()->accountManager()->create();
    $this->delta = Customer::factory()->create(['name' => 'Delta Otel']);
    $this->akdeniz = Customer::factory()->create(['name' => 'Akdeniz Gıda']);
    $this->client = User::factory()->client($this->delta)->create();

    $make = fn (Customer $c, S $s, string $due, ?User $who = null) => Content::factory()->status($s)
        ->create(['customer_id' => $c->id, 'due_date' => $due, 'assignee_id' => ($who ?? $this->am)->id]);

    // Delta: draft, in_review (late), in_review, revision (due in 2 days), published (old due)
    $make($this->delta, S::Draft, '2026-12-10');
    $this->lateReview = $make($this->delta, S::InReview, '2026-11-25');
    $make($this->delta, S::InReview, '2026-12-15');
    $this->soonRevision = $make($this->delta, S::RevisionRequested, '2026-11-29');
    $make($this->delta, S::Published, '2026-11-01');
    // Akdeniz (other AM): approved late, draft late
    $make($this->akdeniz, S::Approved, '2026-11-26', $this->other);
    $make($this->akdeniz, S::Draft, '2026-11-20', $this->other);
});

afterEach(fn () => Carbon::setTestNow());

it('summarises all contents for an AM with scope=all', function () {
    $res = $this->actingAs($this->am)->getJson('/api/dashboard?scope=all')->assertOk();

    expect($res->json('role'))->toBe('account_manager')
        ->and($res->json('kpis'))->toBe(['in_review' => 2, 'overdue' => 3, 'revision_requested' => 1, 'due_this_week' => 1])
        ->and(collect($res->json('urgent'))->pluck('id')->first())->toBe(Content::where('due_date', '2026-11-20')->value('id'));

    $byCustomer = collect($res->json('by_customer'))->keyBy('customer.name');
    expect($byCustomer['Delta Otel']['counts'])->toBe(['draft' => 1, 'in_review' => 2, 'revision_requested' => 1, 'approved' => 0, 'published' => 1])
        ->and($byCustomer['Delta Otel']['overdue'])->toBe(1)
        ->and($byCustomer['Akdeniz Gıda']['counts'])->toBe(['draft' => 1, 'in_review' => 0, 'revision_requested' => 0, 'approved' => 1, 'published' => 0])
        ->and($byCustomer['Akdeniz Gıda']['overdue'])->toBe(2);
});

it('defaults to my assigned contents', function () {
    $res = $this->actingAs($this->am)->getJson('/api/dashboard')->assertOk();

    expect($res->json('scope'))->toBe('mine')
        ->and($res->json('kpis'))->toBe(['in_review' => 2, 'overdue' => 1, 'revision_requested' => 1, 'due_this_week' => 1])
        ->and(collect($res->json('urgent'))->pluck('id')->all())->toBe([$this->lateReview->id, $this->soonRevision->id]);
});

it('never includes drafts or other customers for a client', function () {
    $res = $this->actingAs($this->client)->getJson('/api/dashboard')->assertOk();

    expect($res->json('role'))->toBe('client')
        ->and($res->json('kpis'))->toBe(['in_review' => 2, 'revision_requested' => 1, 'approved' => 0, 'published' => 1])
        ->and($res->json('awaiting'))->toHaveCount(2)
        ->and(collect($res->json('awaiting'))->pluck('status')->unique()->all())->toBe(['in_review']);
});
