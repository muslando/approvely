<?php

use App\Domain\Approval\Exceptions\BodyRequiredException;
use App\Domain\Approval\Exceptions\InvalidTransitionException;
use App\Domain\Approval\TransitionRules;
use App\Domain\Approval\TransitionService;
use App\Enums\ContentStatus;
use App\Models\Content;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

function service(): TransitionService
{
    return app(TransitionService::class);
}

dataset('valid', [
    'submit' => [ContentStatus::Draft, ContentStatus::InReview, 'am'],
    'approve' => [ContentStatus::InReview, ContentStatus::Approved, 'client'],
    'revision' => [ContentStatus::InReview, ContentStatus::RevisionRequested, 'client'],
    'resubmit' => [ContentStatus::RevisionRequested, ContentStatus::InReview, 'am'],
    'publish' => [ContentStatus::Approved, ContentStatus::Published, 'am'],
]);

it('defines exactly five transitions', function () {
    expect(TransitionRules::all())->toHaveCount(5);
});

it('applies each valid transition and records history', function (ContentStatus $from, ContentStatus $to, string $who) {
    [$content, $am, $client] = approvalFixture($from);
    $user = $who === 'am' ? $am : $client;

    $result = service()->apply($content, $to, $user, 'not');

    expect($result->status)->toBe($to)
        ->and($result->fresh()->status)->toBe($to);

    $transition = $result->transitions()->first();
    expect($transition->from_status)->toBe($from)
        ->and($transition->to_status)->toBe($to)
        ->and($transition->user_id)->toBe($user->id)
        ->and($transition->note)->toBe('not')
        ->and($transition->body_snapshot)->toBe($content->body)
        ->and($transition->version)->toBe($result->version);
})->with('valid');

it('rejects every pair not in the table with invalid_transition', function () {
    $checked = 0;

    foreach (ContentStatus::cases() as $from) {
        foreach (ContentStatus::cases() as $to) {
            if (TransitionRules::find($from, $to)) {
                continue;
            }
            [$content, $am, $client] = approvalFixture($from);

            foreach ([$am, $client] as $user) {
                expect(fn () => service()->apply($content, $to, $user))
                    ->toThrow(InvalidTransitionException::class);
            }
            expect($content->fresh()->status)->toBe($from)
                ->and($content->transitions()->count())->toBe(0);
            $checked++;
        }
    }

    expect($checked)->toBe(20);
});

it('rejects a valid pair with the wrong role', function () {
    [$inReview, $am] = approvalFixture(ContentStatus::InReview);
    expect(fn () => service()->apply($inReview, ContentStatus::Approved, $am))
        ->toThrow(AuthorizationException::class);

    [$approved, , $client] = approvalFixture(ContentStatus::Approved);
    expect(fn () => service()->apply($approved, ContentStatus::Published, $client))
        ->toThrow(AuthorizationException::class);

    [$draft, , $client2] = approvalFixture(ContentStatus::Draft);
    expect(fn () => service()->apply($draft, ContentStatus::InReview, $client2))
        ->toThrow(AuthorizationException::class);
});

it('rejects a client of another customer', function () {
    [$content] = approvalFixture(ContentStatus::InReview);
    $otherClient = User::factory()->client()->create();

    expect(fn () => service()->apply($content, ContentStatus::Approved, $otherClient))
        ->toThrow(AuthorizationException::class);
    expect($content->fresh()->status)->toBe(ContentStatus::InReview);
});

it('increments version on submit and resubmit only', function () {
    [$content, $am, $client] = approvalFixture(ContentStatus::Draft);
    expect($content->version)->toBe(0);

    $content = service()->apply($content, ContentStatus::InReview, $am);
    expect($content->version)->toBe(1);

    $content = service()->apply($content, ContentStatus::RevisionRequested, $client, 'Daha kısa');
    expect($content->version)->toBe(1);

    $content = service()->apply($content, ContentStatus::InReview, $am);
    expect($content->version)->toBe(2);

    $content = service()->apply($content, ContentStatus::Approved, $client);
    expect($content->version)->toBe(2)
        ->and($content->transitions()->first()->version)->toBe(2);
});

it('sets published_at on publish', function () {
    [$content, $am] = approvalFixture(ContentStatus::Approved);
    $content->forceFill(['published_at' => null])->save();

    $result = service()->apply($content, ContentStatus::Published, $am);

    expect($result->published_at)->not->toBeNull();
});

it('stores the revision note', function () {
    [$content, , $client] = approvalFixture(ContentStatus::InReview);

    service()->apply($content, ContentStatus::RevisionRequested, $client, 'Daha kısa olsun');

    expect($content->transitions()->first()->note)->toBe('Daha kısa olsun');
});

it('rejects submit with an empty body', function (?string $body) {
    [$content, $am] = approvalFixture(ContentStatus::Draft);
    $content->forceFill(['body' => $body])->save();

    expect(fn () => service()->apply($content, ContentStatus::InReview, $am))
        ->toThrow(BodyRequiredException::class);
    expect($content->fresh()->status)->toBe(ContentStatus::Draft);
})->with([null, '', '   ']);

it('rejects a second transition from a stale model', function () {
    [$content, , $client] = approvalFixture(ContentStatus::InReview);
    $stale = Content::find($content->id);

    service()->apply($content, ContentStatus::Approved, $client);

    expect(fn () => service()->apply($stale, ContentStatus::RevisionRequested, $client))
        ->toThrow(InvalidTransitionException::class);
    expect($content->fresh()->status)->toBe(ContentStatus::Approved)
        ->and($content->transitions()->count())->toBe(1);
});

it('records creation as null to draft', function () {
    [$content, $am] = approvalFixture(ContentStatus::Draft);

    service()->recordCreation($content, $am);

    $t = $content->transitions()->first();
    expect($t->from_status)->toBeNull()
        ->and($t->to_status)->toBe(ContentStatus::Draft)
        ->and($t->user_id)->toBe($am->id);
});

it('lists allowed transitions per role', function () {
    [$content, $am, $client] = approvalFixture(ContentStatus::InReview);
    $other = User::factory()->client()->create();

    $actions = fn (User $u) => array_map(fn ($r) => $r->action, TransitionRules::allowedFor($content, $u));

    expect($actions($client))->toBe(['approve', 'request_revision'])
        ->and($actions($am))->toBe([])
        ->and($actions($other))->toBe([]);
});

it('renders domain exceptions as 422 json with a code', function () {
    $response = (new InvalidTransitionException(ContentStatus::Draft, ContentStatus::Approved))
        ->render(request());

    expect($response->getStatusCode())->toBe(422)
        ->and($response->getData(true)['code'])->toBe('invalid_transition');
});
