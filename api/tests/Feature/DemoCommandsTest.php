<?php

use App\Models\User;

it('seeds demo data when the database is empty', function () {
    $this->artisan('demo:seed-if-empty')->assertSuccessful();

    expect(User::where('email', 'elif@ajans.test')->exists())->toBeTrue();
});

it('does nothing when users already exist', function () {
    User::factory()->create();

    $this->artisan('demo:seed-if-empty')->assertSuccessful();

    expect(User::count())->toBe(1);
});

it('refuses demo:reset in production without --force', function () {
    app()->detectEnvironment(fn () => 'production');
    User::factory()->create();

    $this->artisan('demo:reset')->assertFailed();

    expect(User::count())->toBe(1);
});
