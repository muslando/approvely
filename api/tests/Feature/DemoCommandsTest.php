<?php

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Hash;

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

    expect(Hash::check('Gizli-Demo-42', User::where('email', 'elif@ajans.test')->value('password')))->toBeTrue();
});

it('syncs existing demo account passwords to the configured password', function () {
    $this->seed(DemoSeeder::class);
    $other = User::factory()->create(['password' => 'baska-sifre']);
    config(['demo.password' => 'Yeni-Sifre-7']);

    $this->artisan('demo:sync-accounts')->assertSuccessful();

    expect(Hash::check('Yeni-Sifre-7', User::where('email', 'ayse@deltaotel.test')->value('password')))->toBeTrue()
        ->and(Hash::check('baska-sifre', $other->fresh()->password))->toBeTrue();
});

it('syncs demo account names to the seeder definitions', function () {
    $this->seed(DemoSeeder::class);
    User::where('email', 'elif@ajans.test')->update(['name' => 'Elif Yılmaz', 'avatar_url' => null]);

    $this->artisan('demo:sync-accounts')->assertSuccessful();

    $elif = User::where('email', 'elif@ajans.test')->first();
    expect($elif->name)->toBe('Elif Aksoy')
        ->and($elif->avatar_url)->toBe(DemoSeeder::AVATARS['elif@ajans.test']);
});

it('avoids public demo credentials in production and retires existing default passwords', function (?string $configured) {
    app()->detectEnvironment(fn () => 'production');
    config(['demo.password' => $configured]);
    $this->artisan('demo:seed-if-empty')->assertSuccessful();
    expect(User::count())->toBe(0);

    $legacy = User::factory()->create(['email' => 'elif@ajans.test', 'password' => 'test-only-demo-password']);
    $custom = User::factory()->create(['email' => 'can@ajans.test', 'password' => 'custom-demo-42']);
    $this->artisan('demo:sync-accounts')->assertSuccessful();
    expect(Hash::check('test-only-demo-password', $legacy->fresh()->password))->toBeFalse()
        ->and($custom->fresh()->password)->toBe($custom->password);
})->with([null, 'test-only-demo-password']);
