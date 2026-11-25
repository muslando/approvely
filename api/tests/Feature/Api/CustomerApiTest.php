<?php

use App\Models\Content;
use App\Models\Customer;
use App\Models\User;

it('lets an AM list, create, update customers', function () {
    $am = User::factory()->accountManager()->create();
    $customer = Customer::factory()->create(['name' => 'Delta Otel']);
    Content::factory()->count(2)->create(['customer_id' => $customer->id]);

    $this->actingAs($am)->getJson('/api/customers')
        ->assertOk()
        ->assertJsonPath('0.name', 'Delta Otel')
        ->assertJsonPath('0.contents_count', 2);

    $id = $this->actingAs($am)->postJson('/api/customers', ['name' => 'Mavi Tekstil', 'account_manager_id' => $am->id])
        ->assertCreated()
        ->assertJsonPath('account_manager.id', $am->id)
        ->json('id');

    $this->actingAs($am)->patchJson("/api/customers/{$id}", ['name' => 'Mavi Tekstil A.Ş.'])
        ->assertOk()
        ->assertJsonPath('name', 'Mavi Tekstil A.Ş.');
});

it('refuses to delete a customer with contents', function () {
    $am = User::factory()->accountManager()->create();
    $busy = Customer::factory()->create();
    Content::factory()->create(['customer_id' => $busy->id]);
    $empty = Customer::factory()->create();

    $this->actingAs($am)->deleteJson("/api/customers/{$busy->id}")
        ->assertStatus(422)->assertJsonPath('code', 'customer_has_contents');
    $this->actingAs($am)->deleteJson("/api/customers/{$empty->id}")->assertNoContent();
});

it('forbids customer endpoints for clients', function () {
    $client = User::factory()->client()->create();

    $this->actingAs($client)->getJson('/api/customers')->assertForbidden();
    $this->actingAs($client)->postJson('/api/customers', ['name' => 'x'])->assertForbidden();
});

it('lists account managers for assignee pickers', function () {
    $am = User::factory()->accountManager()->create(['name' => 'Elif']);
    User::factory()->client()->create();

    $names = collect($this->actingAs($am)->getJson('/api/account-managers')->assertOk()->json())->pluck('name');

    expect($names)->toContain('Elif')
        ->and($names)->toHaveCount(User::where('role', 'account_manager')->count());
});
