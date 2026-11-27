<?php

use App\Enums\ContentStatus;
use App\Models\Content;
use App\Models\ContentImage;
use App\Models\ContentTransition;
use App\Models\Customer;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Hash;

it('never reuses an image id across demo resets', function () {
    // Image URLs are cached as immutable, so a reset that restarts ids at 1 would show the old bytes.
    $before = time();
    $this->seed(DemoSeeder::class);

    expect(ContentImage::min('id'))->toBeGreaterThanOrEqual($before);
});

it('creates the demo accounts, customers and every status', function () {
    $this->seed(DemoSeeder::class);

    foreach (['elif@ajans.test', 'can@ajans.test', 'ayse@deltaotel.test', 'burak@akdenizgida.test', 'selin@egetekstil.test'] as $email) {
        $user = User::where('email', $email)->first();
        expect($user)->not->toBeNull()
            ->and(Hash::check('test-only-demo-password', $user->password))->toBeTrue()
            ->and($user->avatar_url)->toStartWith('https://');
    }

    expect(Customer::pluck('name')->all())->toEqualCanonicalizing(['Delta Otel', 'Akdeniz Gıda', 'Ege Tekstil']);

    foreach (Customer::all() as $customer) {
        expect($customer->approvers()->count())->toBe(2)
            ->and($customer->contents()->count())->toBeGreaterThanOrEqual(6);
    }

    $statuses = Content::pluck('status')->map->value->unique()->values()->sort()->values()->all();
    expect($statuses)->toEqual(collect(ContentStatus::values())->sort()->values()->all())
        ->and(Content::overdue()->count())->toBeGreaterThanOrEqual(3)
        ->and(ContentTransition::where('note', 'Daha kısa olsun, 15 Aralık kampanya tarihini ekleyin.')->exists())->toBeTrue();

    // History is consistent with current status for every content.
    foreach (Content::all() as $content) {
        expect($content->transitions()->first()->to_status)->toBe($content->status);
    }
});

it('seeds at least one content for every social channel', function () {
    $this->seed(DemoSeeder::class);

    $types = Content::pluck('type')->map->value->unique()->all();

    expect($types)->toContain('instagram', 'facebook', 'linkedin', 'x', 'tiktok', 'youtube');
});
