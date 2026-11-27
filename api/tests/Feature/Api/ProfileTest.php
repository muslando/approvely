<?php

use App\Models\User;

it('updates the signed-in client profile without changing privileges or another user', function () {
    $client = User::factory()->client()->create();
    $other = User::factory()->accountManager()->create();

    $this->actingAs($client)->patchJson('/api/me', [
        'id' => $other->id,
        'role' => 'account_manager',
        'name' => 'Yeni İsim',
        'email' => 'yeni@example.test',
    ])->assertOk()->assertJsonPath('role', 'client')->assertJsonPath('id', $client->id);

    expect($client->fresh()->name)->toBe('Yeni İsim')
        ->and($other->fresh()->name)->toBe($other->name);

    $this->patchJson('/api/me', ['email' => $other->email])
        ->assertUnprocessable()->assertJsonValidationErrors('email');
});

it('requires a session to update a profile', function () {
    $this->patchJson('/api/me', ['name' => 'Yeni İsim'])->assertUnauthorized();
});
