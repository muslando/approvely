<?php

use App\Enums\ContentStatus;
use App\Models\Content;
use App\Models\ContentTransition;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

afterEach(fn () => Carbon::setTestNow());

it('rejects invalid status at db level', function () {
    $content = Content::factory()->create();

    expect(fn () => DB::table('contents')->where('id', $content->id)->update(['status' => 'bogus']))
        ->toThrow(QueryException::class);
});

it('requires customer_id for client users at db level', function () {
    DB::table('users')->insert([
        'name' => 'AM', 'email' => 'am@example.test', 'password' => 'secret',
        'role' => 'account_manager', 'customer_id' => null,
    ]);

    expect(fn () => DB::table('users')->insert([
        'name' => 'X',
        'email' => 'x@example.test',
        'password' => 'secret',
        'role' => 'client',
        'customer_id' => null,
    ]))->toThrow(QueryException::class);
});

it('treats past due non-published content as overdue', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-27 10:00', 'Europe/Istanbul'));

    $late = Content::factory()->status(ContentStatus::InReview)->create(['due_date' => '2026-11-26']);
    Content::factory()->status(ContentStatus::InReview)->create(['due_date' => '2026-11-27']);
    Content::factory()->status(ContentStatus::Published)->create(['due_date' => '2026-11-01']);

    expect(Content::overdue()->pluck('id')->all())->toBe([$late->id]);
});

it('overdue uses Istanbul date at UTC midnight boundary', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-26 22:30', 'UTC'));

    $content = Content::factory()->status(ContentStatus::Draft)->create(['due_date' => '2026-11-26']);

    expect($content->fresh()->is_overdue)->toBeTrue()
        ->and(Content::overdue()->count())->toBe(1);
});

it('content transitions are append-only', function () {
    $transition = ContentTransition::factory()->create();

    expect(fn () => $transition->update(['note' => 'x']))->toThrow(LogicException::class)
        ->and(fn () => $transition->delete())->toThrow(LogicException::class);
});

it('marks only draft and revision_requested as editable', function () {
    $editable = array_values(array_filter(ContentStatus::cases(), fn ($s) => $s->isEditable()));

    expect($editable)->toBe([ContentStatus::Draft, ContentStatus::RevisionRequested]);
});

it('accepts the new channel types at db level', function () {
    $content = Content::factory()->create();

    DB::table('contents')->where('id', $content->id)->update(['type' => 'linkedin']);

    expect(DB::table('contents')->where('id', $content->id)->value('type'))->toBe('linkedin');
});

it('still rejects unknown content types at db level', function () {
    $content = Content::factory()->create();

    expect(fn () => DB::table('contents')->where('id', $content->id)->update(['type' => 'myspace']))
        ->toThrow(QueryException::class);
});
