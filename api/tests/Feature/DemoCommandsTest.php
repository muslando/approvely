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

it('resets once per token', function () {
    User::factory()->create(['email' => 'eski@ajans.test']);

    $this->artisan('demo:reset', ['--once' => 'sabah'])->assertSuccessful();

    expect(User::where('email', 'eski@ajans.test')->exists())->toBeFalse()
        ->and(User::where('email', 'elif@ajans.test')->exists())->toBeTrue();

    User::factory()->create(['email' => 'yeni@ajans.test']);

    $this->artisan('demo:reset', ['--once' => 'sabah'])->assertSuccessful();

    expect(User::where('email', 'yeni@ajans.test')->exists())->toBeTrue();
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

it('creates and changes no demo accounts without DEMO_PASSWORD', function (string $environment, ?string $configured) {
    app()->detectEnvironment(fn () => $environment);
    config(['demo.password' => $configured]);

    $this->artisan('demo:seed-if-empty')->assertSuccessful();
    expect(User::count())->toBe(0);

    $existing = User::factory()->create(['email' => 'elif@ajans.test', 'name' => 'Eski Ad']);
    $this->artisan('demo:sync-accounts')->assertSuccessful();
    expect($existing->fresh()->password)->toBe($existing->password)
        ->and($existing->fresh()->name)->toBe('Eski Ad');
})->with(['local', 'production'])->with([null, '  ']);
