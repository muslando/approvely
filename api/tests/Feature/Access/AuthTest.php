<?php

use App\Models\Customer;
use App\Models\User;

beforeEach(function () {
    // SPA requests arrive from the Nuxt origin; Sanctum treats them as stateful.
    $this->withHeaders(['Origin' => 'http://localhost:3000', 'Referer' => 'http://localhost:3000/login']);
});

it('logs in with a session and returns me', function () {
    $customer = Customer::factory()->create(['name' => 'Delta Otel']);
    $user = User::factory()->client($customer)->create(['email' => 'ayse@deltaotel.test', 'password' => 'test-only-demo-password']);

    $this->postJson('/api/login', ['email' => 'ayse@deltaotel.test', 'password' => 'test-only-demo-password'])
        ->assertOk()
        ->assertJsonPath('data.id', $user->id)
        ->assertJsonPath('data.role', 'client')
        ->assertJsonPath('data.customer.name', 'Delta Otel')
        ->assertJsonMissingPath('data.password');

    $this->getJson('/api/me')->assertOk()->assertJsonPath('data.email', 'ayse@deltaotel.test');
});

it('rejects bad credentials with 422', function () {
    User::factory()->create(['email' => 'elif@ajans.test', 'password' => 'test-only-demo-password']);

    $this->postJson('/api/login', ['email' => 'elif@ajans.test', 'password' => 'wrong'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('email');

    $this->getJson('/api/me')->assertUnauthorized();
});

it('throttles login after 5 failed attempts', function () {
    User::factory()->create(['email' => 'elif@ajans.test', 'password' => 'test-only-demo-password']);

    foreach (range(1, 5) as $_) {
        $this->postJson('/api/login', ['email' => 'elif@ajans.test', 'password' => 'wrong'])->assertStatus(422);
    }

    $this->postJson('/api/login', ['email' => 'elif@ajans.test', 'password' => 'test-only-demo-password'])->assertStatus(429);
});

it('returns 401 for guests on /api/me', function () {
    $this->getJson('/api/me')->assertUnauthorized();
});

it('logs out', function () {
    $user = User::factory()->create(['password' => 'test-only-demo-password']);
    $this->postJson('/api/login', ['email' => $user->email, 'password' => 'test-only-demo-password'])->assertOk();

    $this->postJson('/api/logout')->assertNoContent();

    $this->app['auth']->forgetGuards();
    $this->getJson('/api/me')->assertUnauthorized();
});
