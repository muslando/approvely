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

it('seeds demo accounts with the configured password', function () {
    config(['demo.password' => 'Gizli-Demo-42']);

    $this->artisan('demo:seed-if-empty')->assertSuccessful();

    expect(Illuminate\Support\Facades\Hash::check('Gizli-Demo-42', User::where('email', 'elif@ajans.test')->value('password')))->toBeTrue();
});

it('syncs existing demo account passwords to the configured password', function () {
    $this->seed(Database\Seeders\DemoSeeder::class);
    $other = User::factory()->create(['password' => 'baska-sifre']);
    config(['demo.password' => 'Yeni-Sifre-7']);

    $this->artisan('demo:sync-accounts')->assertSuccessful();

    expect(Illuminate\Support\Facades\Hash::check('Yeni-Sifre-7', User::where('email', 'ayse@deltaotel.test')->value('password')))->toBeTrue()
        ->and(Illuminate\Support\Facades\Hash::check('baska-sifre', $other->fresh()->password))->toBeTrue();
});

it('syncs demo account names to the seeder definitions', function () {
    $this->seed(Database\Seeders\DemoSeeder::class);
    User::where('email', 'elif@ajans.test')->update(['name' => 'Elif Yılmaz']);

    $this->artisan('demo:sync-accounts')->assertSuccessful();

    expect(User::where('email', 'elif@ajans.test')->value('name'))->toBe('Elif Aksoy');
});
