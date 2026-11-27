<?php

use App\Enums\ContentStatus as S;
use App\Models\Content;
use App\Models\ContentTransition;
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

describe('period metrics', function () {
    beforeEach(function () {
        $this->move = fn (Content $c, ?S $from, S $to, string $at) => ContentTransition::factory()->create([
            'content_id' => $c->id, 'from_status' => $from, 'to_status' => $to,
            'user_id' => $this->am->id, 'created_at' => Carbon::parse($at, 'Europe/Istanbul'),
        ]);
    });

    it('computes average approval days from the last submission', function () {
        $a = Content::factory()->status(S::Approved)->create(['customer_id' => $this->delta->id, 'assignee_id' => $this->am->id]);
        $b = Content::factory()->status(S::Approved)->create(['customer_id' => $this->delta->id, 'assignee_id' => $this->am->id]);
        ($this->move)($a, S::Draft, S::InReview, '2026-11-20 10:00');
        ($this->move)($a, S::InReview, S::RevisionRequested, '2026-11-21 10:00');
        ($this->move)($a, S::RevisionRequested, S::InReview, '2026-11-24 10:00');
        ($this->move)($a, S::InReview, S::Approved, '2026-11-26 10:00');
        ($this->move)($b, S::Draft, S::InReview, '2026-11-25 10:00');
        ($this->move)($b, S::InReview, S::Approved, '2026-11-26 10:00');

        $res = $this->actingAs($this->am)->getJson('/api/dashboard?period=month')->assertOk();

        expect($res->json('period'))->toBe('month')
            ->and($res->json('avg_approval_days'))->toEqual(1.5)
            ->and($res->json('first_round_rate'))->toBe(50);
    });

    it('buckets in-review contents by days since their last submission', function () {
        $make = fn (string $title) => Content::factory()->status(S::InReview)->create(['customer_id' => $this->delta->id, 'assignee_id' => $this->am->id, 'title' => $title]);
        $fresh = $make('Taze');
        $resent = $make('Yeniden gönderilen');
        $old = $make('Bekleyen');
        ($this->move)($fresh, S::Draft, S::InReview, '2026-11-26 12:00');
        ($this->move)($resent, S::Draft, S::InReview, '2026-11-10 10:00');
        ($this->move)($resent, S::RevisionRequested, S::InReview, '2026-11-24 09:00');
        ($this->move)($old, S::Draft, S::InReview, '2026-11-18 10:00');
        Content::where('status', S::InReview->value)->whereNotIn('id', [$fresh->id, $resent->id, $old->id])
            ->update(['updated_at' => Carbon::parse('2026-11-22 10:00', 'Europe/Istanbul')]);

        $res = $this->actingAs($this->am)->getJson('/api/dashboard')->assertOk();

        // fresh 0d, resent 3d, old 9d; the two seeded reviews have no transition → updated_at, 5d
        expect($res->json('review_aging.buckets'))->toBe([1, 1, 2, 1])
            ->and($res->json('review_aging.oldest'))->toBe(['id' => $old->id, 'title' => 'Bekleyen', 'customer' => 'Delta Otel', 'days' => 9]);
    });

    it('returns null metrics when nothing was approved in the period', function () {
        $res = $this->actingAs($this->am)->getJson('/api/dashboard?period=week')->assertOk();

        expect($res->json('avg_approval_days'))->toBeNull()
            ->and($res->json('first_round_rate'))->toBeNull();
    });

    it('falls back to week for an unknown period', function () {
        $this->actingAs($this->am)->getJson('/api/dashboard?period=decade')->assertOk()->assertJsonPath('period', 'week');
    });

    it('returns seven days of the current week with open contents', function () {
        $res = $this->actingAs($this->am)->getJson('/api/dashboard?scope=all')->assertOk();

        expect($res->json('due_by_day'))->toBe([
            ['date' => '2026-11-23', 'count' => 0],
            ['date' => '2026-11-24', 'count' => 0],
            ['date' => '2026-11-25', 'count' => 1],
            ['date' => '2026-11-26', 'count' => 1],
            ['date' => '2026-11-27', 'count' => 0],
            ['date' => '2026-11-28', 'count' => 0],
            ['date' => '2026-11-29', 'count' => 1],
        ]);
    });

    it('uses the Istanbul calendar week just after midnight on Monday', function () {
        Carbon::setTestNow(Carbon::parse('2026-11-30 00:30', 'Europe/Istanbul'));

        $res = $this->actingAs($this->am)->getJson('/api/dashboard')->assertOk();

        expect($res->json('due_by_day.0.date'))->toBe('2026-11-30')
            ->and($res->json('due_by_day.6.date'))->toBe('2026-12-06');
    });

    it('filters everything by customer_id', function () {
        $res = $this->actingAs($this->am)->getJson("/api/dashboard?scope=all&customer_id={$this->akdeniz->id}")->assertOk();

        expect($res->json('customer_id'))->toBe($this->akdeniz->id)
            ->and(collect($res->json('by_customer'))->pluck('customer.name')->all())->toBe(['Akdeniz Gıda'])
            ->and($res->json('kpis'))->toBe(['in_review' => 0, 'overdue' => 2, 'revision_requested' => 0, 'due_this_week' => 0]);
    });
});
