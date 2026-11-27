<?php

use App\Domain\Approval\Exceptions\ContentLockedException;
use App\Enums\ContentStatus;
use App\Http\Controllers\Api\ContentController;
use App\Models\Content;
use App\Models\ContentTransition;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Support\Carbon;

afterEach(fn () => Carbon::setTestNow());

it('creates a draft content and records creation', function () {
    $am = User::factory()->accountManager()->create();
    $customer = Customer::factory()->create();

    $response = $this->actingAs($am)->postJson('/api/contents', [
        'title' => 'Kış kampanyası',
        'type' => 'instagram',
        'customer_id' => $customer->id,
        'assignee_id' => $am->id,
        'due_date' => '2026-12-10',
        'brief' => 'Erken rezervasyon',
    ])->assertCreated()
        ->assertJsonPath('status', 'draft')
        ->assertJsonPath('status_label', 'Taslak')
        ->assertJsonPath('customer.name', $customer->name)
        ->assertJsonPath('version', 0);

    $content = Content::find($response->json('id'));
    expect($content->transitions()->first()->to_status)->toBe(ContentStatus::Draft);
});

it('validates content input', function () {
    $am = User::factory()->accountManager()->create();
    $client = User::factory()->client()->create();

    $this->actingAs($am)->postJson('/api/contents', [
        'title' => '', 'type' => 'fax', 'customer_id' => 999, 'assignee_id' => $client->id, 'due_date' => 'yarın',
    ])->assertStatus(422)
        ->assertJsonValidationErrors(['title', 'type', 'customer_id', 'assignee_id', 'due_date'])
        ->assertJsonPath('message', 'Başlık zorunlu. (ve 4 hata daha)')
        ->assertJsonPath('errors.title.0', 'Başlık zorunlu.')
        ->assertJsonPath('errors.due_date.0', 'Teslim tarihi geçerli bir tarih olmalı.');
});

it('ignores status in create and update payloads', function () {
    [$content, $am] = approvalFixture(ContentStatus::Draft);

    $this->actingAs($am)->patchJson("/api/contents/{$content->id}", ['status' => 'published', 'title' => 'Yeni'])
        ->assertOk()
        ->assertJsonPath('status', 'draft')
        ->assertJsonPath('title', 'Yeni');
});

it('lets an AM edit content in editable states', function (ContentStatus $status) {
    [$content, $am] = approvalFixture($status);

    $this->actingAs($am)->patchJson("/api/contents/{$content->id}", ['body' => 'Yeni metin'])
        ->assertOk()
        ->assertJsonPath('body', 'Yeni metin');
})->with([ContentStatus::Draft, ContentStatus::RevisionRequested]);

it('locks content outside editable states', function (ContentStatus $status) {
    [$content, $am] = approvalFixture($status);

    $this->actingAs($am)->patchJson("/api/contents/{$content->id}", ['body' => 'Değişiklik'])
        ->assertStatus(422)
        ->assertJsonPath('code', 'content_locked');

    expect($content->fresh()->body)->not->toBe('Değişiklik');
})->with([ContentStatus::InReview, ContentStatus::Approved, ContentStatus::Published]);

it('deletes only drafts', function () {
    [$draft, $am] = approvalFixture(ContentStatus::Draft);
    [$inReview] = approvalFixture(ContentStatus::InReview);

    $this->actingAs($am)->deleteJson("/api/contents/{$inReview->id}")
        ->assertStatus(422)->assertJsonPath('code', 'content_locked');
    $this->actingAs($am)->deleteJson("/api/contents/{$draft->id}")->assertNoContent();

    expect(Content::find($draft->id))->toBeNull()->and(Content::find($inReview->id))->not->toBeNull();
});

it('gives clients 404 for drafts and other customers on every content route', function () {
    [$draft, , $client] = approvalFixture(ContentStatus::Draft);
    [$foreign] = approvalFixture(ContentStatus::InReview);

    foreach ([$draft, $foreign] as $content) {
        $this->actingAs($client)->getJson("/api/contents/{$content->id}")->assertNotFound();
        $this->actingAs($client)->postJson("/api/contents/{$content->id}/transitions", ['to' => 'approved'])->assertNotFound();
        $this->actingAs($client)->patchJson("/api/contents/{$content->id}", ['title' => 'x'])->assertNotFound();
        $this->actingAs($client)->deleteJson("/api/contents/{$content->id}")->assertNotFound();
    }
});

it('gives clients 403 on create, update and delete of visible content', function () {
    [$content, , $client] = approvalFixture(ContentStatus::InReview);

    $this->actingAs($client)->postJson('/api/contents', [])->assertForbidden();
    $this->actingAs($client)->patchJson("/api/contents/{$content->id}", ['title' => 'x'])->assertForbidden();
    $this->actingAs($client)->deleteJson("/api/contents/{$content->id}")->assertForbidden();
});

it('lists only visible contents for clients', function () {
    [$own, , $client] = approvalFixture(ContentStatus::InReview);
    Content::factory()->status(ContentStatus::Draft)->create(['customer_id' => $own->customer_id]);
    approvalFixture(ContentStatus::InReview);

    $this->actingAs($client)->getJson('/api/contents')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $own->id);
});

it('filters by status, customer, assignee and overdue', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-27 10:00', 'Europe/Istanbul'));
    $am = User::factory()->accountManager()->create();
    $other = User::factory()->accountManager()->create();
    $customer = Customer::factory()->create();

    $mineLate = Content::factory()->status(ContentStatus::InReview)->create(['assignee_id' => $am->id, 'customer_id' => $customer->id, 'due_date' => '2026-11-20']);
    $mineDraft = Content::factory()->status(ContentStatus::Draft)->create(['assignee_id' => $am->id, 'due_date' => '2026-12-20']);
    $othersApproved = Content::factory()->status(ContentStatus::Approved)->create(['assignee_id' => $other->id, 'customer_id' => $customer->id, 'due_date' => '2026-12-01']);

    $ids = fn (string $query) => collect($this->actingAs($am)->getJson("/api/contents?{$query}")->assertOk()->json('data'))->pluck('id')->all();

    expect($ids('status=in_review,approved'))->toEqualCanonicalizing([$mineLate->id, $othersApproved->id])
        ->and($ids("customer_id={$customer->id}"))->toEqualCanonicalizing([$mineLate->id, $othersApproved->id])
        ->and($ids('assignee=me'))->toEqualCanonicalizing([$mineLate->id, $mineDraft->id])
        ->and($ids('overdue=1'))->toBe([$mineLate->id])
        ->and($ids('q='.urlencode(mb_substr($mineDraft->title, 0, 6))))->toContain($mineDraft->id);
});

it('sorts the list by due date and paginates', function () {
    $am = User::factory()->accountManager()->create();
    Content::factory()->create(['due_date' => '2026-12-05']);
    Content::factory()->create(['due_date' => '2026-12-01']);

    $this->actingAs($am)->getJson('/api/contents?per_page=1')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.due_date', '2026-12-01')
        ->assertJsonPath('meta.total', 2);
});

it('creates content for the new social channels', function (string $type, string $label) {
    $am = User::factory()->accountManager()->create();
    $customer = Customer::factory()->create();

    $this->actingAs($am)->postJson('/api/contents', [
        'title' => 'Kanal testi',
        'type' => $type,
        'customer_id' => $customer->id,
        'assignee_id' => $am->id,
        'due_date' => '2026-12-10',
    ])->assertCreated()
        ->assertJsonPath('type', $type)
        ->assertJsonPath('type_label', $label);
})->with([
    ['facebook', 'Facebook'],
    ['linkedin', 'LinkedIn'],
    ['x', 'X'],
    ['tiktok', 'TikTok'],
    ['youtube', 'YouTube'],
]);

describe('list filters', function () {
    beforeEach(function () {
        $this->am = User::factory()->accountManager()->create();
        $this->other = User::factory()->accountManager()->create();
        $this->customer = Customer::factory()->create();
        $this->client = User::factory()->client($this->customer)->create();

        $make = fn (ContentStatus $s, User $who, string $type = 'instagram', string $due = '2026-12-10') => Content::factory()->status($s)
            ->create(['customer_id' => $this->customer->id, 'assignee_id' => $who->id, 'type' => $type, 'due_date' => $due]);

        $this->myDraft = $make(ContentStatus::Draft, $this->am, 'linkedin', '2026-11-01');
        $this->myRevision = $make(ContentStatus::RevisionRequested, $this->am, 'facebook', '2026-11-30');
        $this->myApproved = $make(ContentStatus::Approved, $this->am, 'instagram', '2026-12-01');
        $this->myReview = $make(ContentStatus::InReview, $this->am, 'instagram', '2026-10-31');
        $this->myPublished = $make(ContentStatus::Published, $this->am, 'x', '2026-11-15');
        $this->theirDraft = $make(ContentStatus::Draft, $this->other, 'linkedin', '2026-11-20');
    });

    $ids = fn ($res) => collect($res->json('data'))->pluck('id')->sort()->values()->all();

    it('filters by a list of channel types', function () use ($ids) {
        $res = $this->actingAs($this->am)->getJson('/api/contents?type=linkedin,facebook,fax')->assertOk();

        expect($ids($res))->toBe(collect([$this->myDraft->id, $this->myRevision->id, $this->theirDraft->id])->sort()->values()->all());
    });

    it('returns only my-turn items with turn=mine', function () use ($ids) {
        $res = $this->actingAs($this->am)->getJson('/api/contents?turn=mine')->assertOk();

        expect($ids($res))->toBe(collect([$this->myDraft->id, $this->myRevision->id, $this->myApproved->id])->sort()->values()->all());
    });

    it('returns items waiting on the client with turn=waiting', function () use ($ids) {
        $res = $this->actingAs($this->am)->getJson('/api/contents?turn=waiting')->assertOk();

        expect($ids($res))->toBe([$this->myReview->id]);
    });

    it('filters by an inclusive due date range', function () use ($ids) {
        $res = $this->actingAs($this->am)->getJson('/api/contents?due_from=2026-11-01&due_to=2026-11-30')->assertOk();

        expect($ids($res))->toBe(collect([$this->myDraft->id, $this->myRevision->id, $this->myPublished->id, $this->theirDraft->id])->sort()->values()->all());
    });

    it('ignores an invalid due date', function () {
        $this->actingAs($this->am)->getJson('/api/contents?due_from=yarın')->assertOk()->assertJsonCount(6, 'data');
    });

    it('includes the latest revision note on revision-requested items in the list', function () {
        $note = fn (string $text, string $at) => $this->travelTo($at, fn () => ContentTransition::create([
            'content_id' => $this->myRevision->id, 'from_status' => 'in_review', 'to_status' => 'revision_requested',
            'user_id' => $this->client->id, 'note' => $text, 'version' => 1,
        ]));
        $note('Eski not', '2026-11-01 10:00:00');
        $note("Fiyatı ilk karta alalım\nTarih de yazsın", '2026-11-02 10:00:00');

        $rows = collect($this->actingAs($this->am)->getJson('/api/contents')->assertOk()->json('data'))->keyBy('id');

        expect($rows[$this->myRevision->id]['revision_note'])->toBe("Fiyatı ilk karta alalım\nTarih de yazsın")
            ->and($rows[$this->myDraft->id]['revision_note'])->toBeNull();
    });

    it('ignores turn for clients', function () {
        // client sees non-drafts of own customer: revision, approved, in_review, published
        $this->actingAs($this->client)->getJson('/api/contents?turn=mine')->assertOk()->assertJsonCount(4, 'data');
    });
});

it('preserves submitted content when deletion started from a stale draft', function () {
    [$draft, $manager] = approvalFixture();
    $this->actingAs($manager);
    Content::whereKey($draft->id)->update(['status' => ContentStatus::InReview->value]);

    expect(fn () => app(ContentController::class)->destroy($draft))
        ->toThrow(ContentLockedException::class);
    expect($draft->fresh()->status)->toBe(ContentStatus::InReview);
});
