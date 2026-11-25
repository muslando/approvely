<?php

use App\Enums\ContentStatus;
use App\Models\Content;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)
    ->in('Unit');

/**
 * A content in the given status, its account manager and an approver of the same customer.
 *
 * @return array{0: Content, 1: User, 2: User}
 */
function approvalFixture(ContentStatus $status = ContentStatus::Draft): array
{
    $am = User::factory()->accountManager()->create();
    $customer = Customer::factory()->create(['account_manager_id' => $am->id]);
    $client = User::factory()->client($customer)->create();

    $content = Content::factory()->status($status)->create([
        'customer_id' => $customer->id,
        'assignee_id' => $am->id,
        'body' => 'Kışın en sıcak kaçamağı Delta\'da!',
    ]);

    return [$content, $am, $client];
}
