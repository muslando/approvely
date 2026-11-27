<?php

use App\Models\Content;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('lists the team for an AM: managers first, with avatar, customer and assigned count', function () {
    $customer = Customer::factory()->create(['name' => 'Delta Otel']);
    $am = User::factory()->accountManager()->create(['name' => 'Zeynep', 'avatar_url' => 'https://example.test/z.jpg']);
    User::factory()->client($customer)->create(['name' => 'Ayşe']);
    Content::factory()->count(2)->create(['customer_id' => $customer->id, 'assignee_id' => $am->id]);

    $users = collect($this->actingAs($am)->getJson('/api/users')->assertOk()->json());

    expect($users->pluck('role')->all())->toBe($users->pluck('role')->sort()->values()->all());

    $zeynep = $users->firstWhere('id', $am->id);
    expect($zeynep['avatar_url'])->toBe('https://example.test/z.jpg')
        ->and($zeynep['assigned_contents_count'])->toBe(2);

    expect($users->firstWhere('name', 'Ayşe'))
        ->role->toBe('client')
        ->customer->toBe(['id' => $customer->id, 'name' => 'Delta Otel']);
});

it('forbids the team list for clients', function () {
    $client = User::factory()->client()->create();

    $this->actingAs($client)->getJson('/api/users')->assertForbidden();
});

it('requires authentication for the team list', function () {
    $this->getJson('/api/users')->assertUnauthorized();
});

it('lets an AM create a client approver who can then log in', function () {
    $am = User::factory()->accountManager()->create();
    $customer = Customer::factory()->create();

    $this->actingAs($am)->postJson('/api/users', [
        'name' => 'Can Yılmaz',
        'email' => 'can@firma.test',
        'role' => 'client',
        'customer_id' => $customer->id,
        'password' => 'gizli-sifre-1',
    ])->assertCreated()
        ->assertJsonPath('role', 'client')
        ->assertJsonPath('customer.id', $customer->id)
        ->assertJsonMissingPath('password');

    expect(Hash::check('gizli-sifre-1', User::where('email', 'can@firma.test')->value('password')))->toBeTrue();
});

it('validates new users: unique email, password, customer for clients', function () {
    $am = User::factory()->accountManager()->create(['email' => 'taken@ajans.test']);

    $this->actingAs($am)->postJson('/api/users', [
        'name' => 'X', 'email' => 'taken@ajans.test', 'role' => 'client', 'password' => 'kisa',
    ])->assertUnprocessable()->assertJsonValidationErrors(['email', 'password', 'customer_id']);
});

it('updates a user and changes the password only when given', function () {
    $am = User::factory()->accountManager()->create();
    $other = User::factory()->accountManager()->create(['password' => 'eski-sifre-1']);

    $this->actingAs($am)->patchJson("/api/users/{$other->id}", ['name' => 'Yeni Ad', 'email' => $other->email])
        ->assertOk()->assertJsonPath('name', 'Yeni Ad');
    expect(Hash::check('eski-sifre-1', $other->fresh()->password))->toBeTrue();

    $this->actingAs($am)->patchJson("/api/users/{$other->id}", ['password' => 'yeni-sifre-1'])->assertOk();
    expect(Hash::check('yeni-sifre-1', $other->fresh()->password))->toBeTrue();
});

it('moves a client to account manager and clears the customer', function () {
    $am = User::factory()->accountManager()->create();
    $client = User::factory()->client()->create();

    $this->actingAs($am)->patchJson("/api/users/{$client->id}", ['role' => 'account_manager'])
        ->assertOk()->assertJsonPath('customer', null);
});

it('blocks role changes that would orphan work or lock yourself out', function () {
    $am = User::factory()->accountManager()->create();
    $busy = User::factory()->accountManager()->create();
    $customer = Customer::factory()->create(['account_manager_id' => $busy->id]);

    $this->actingAs($am)->patchJson("/api/users/{$am->id}", ['role' => 'client', 'customer_id' => $customer->id])
        ->assertUnprocessable()->assertJsonValidationErrors('role');
    $this->actingAs($am)->patchJson("/api/users/{$busy->id}", ['role' => 'client', 'customer_id' => $customer->id])
        ->assertUnprocessable()->assertJsonValidationErrors('role');
});

it('forbids user management for clients', function () {
    $client = User::factory()->client()->create();

    $this->actingAs($client)->postJson('/api/users', ['name' => 'x'])->assertForbidden();
    $this->actingAs($client)->patchJson("/api/users/{$client->id}", ['password' => 'yeni-sifre-1'])->assertForbidden();
});
