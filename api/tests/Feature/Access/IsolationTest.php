<?php

use App\Enums\ContentStatus;
use App\Models\Content;
use App\Models\Customer;
use App\Models\User;

beforeEach(function () {
    $this->customerA = Customer::factory()->create();
    $this->customerB = Customer::factory()->create();
    $this->clientA = User::factory()->client($this->customerA)->create();
    $this->am = User::factory()->accountManager()->create();

    $this->ownInReview = Content::factory()->status(ContentStatus::InReview)->create(['customer_id' => $this->customerA->id]);
    $this->ownApproved = Content::factory()->status(ContentStatus::Approved)->create(['customer_id' => $this->customerA->id]);
    $this->ownDraft = Content::factory()->status(ContentStatus::Draft)->create(['customer_id' => $this->customerA->id]);
    $this->otherInReview = Content::factory()->status(ContentStatus::InReview)->create(['customer_id' => $this->customerB->id]);
});

it('hides drafts and other customers content from a client', function () {
    $this->actingAs($this->clientA);

    expect(Content::pluck('id')->all())
        ->toEqualCanonicalizing([$this->ownInReview->id, $this->ownApproved->id])
        ->and(Content::find($this->ownDraft->id))->toBeNull()
        ->and(Content::find($this->otherInReview->id))->toBeNull();
});

it('shows all contents to an account manager', function () {
    $this->actingAs($this->am);

    expect(Content::count())->toBe(4);
});

it('applies no filter without an authenticated user', function () {
    expect(Content::count())->toBe(4);
});

it('policy allows mutations only for account managers', function () {
    expect($this->am->can('create', Content::class))->toBeTrue()
        ->and($this->am->can('update', $this->ownDraft))->toBeTrue()
        ->and($this->am->can('useAi', Content::class))->toBeTrue()
        ->and($this->clientA->can('create', Content::class))->toBeFalse()
        ->and($this->clientA->can('update', $this->ownInReview))->toBeFalse()
        ->and($this->clientA->can('delete', $this->ownInReview))->toBeFalse()
        ->and($this->clientA->can('useAi', Content::class))->toBeFalse()
        ->and($this->clientA->can('view', $this->ownInReview))->toBeTrue()
        ->and($this->clientA->can('view', $this->otherInReview))->toBeFalse()
        ->and($this->clientA->can('view', $this->ownDraft))->toBeFalse();
});

it('customer policy is account manager only', function () {
    expect($this->am->can('viewAny', Customer::class))->toBeTrue()
        ->and($this->am->can('create', Customer::class))->toBeTrue()
        ->and($this->clientA->can('viewAny', Customer::class))->toBeFalse()
        ->and($this->clientA->can('update', $this->customerA))->toBeFalse();
});
