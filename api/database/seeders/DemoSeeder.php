<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public const PASSWORD = 'test-only-demo-password';

    public function run(): void
    {
        $elif = $this->user('Elif Yılmaz', 'elif@ajans.test', UserRole::AccountManager);
        $this->user('Can Demir', 'can@ajans.test', UserRole::AccountManager);

        $delta = Customer::create(['name' => 'Delta Otel', 'contact_email' => 'pazarlama@deltaotel.test', 'account_manager_id' => $elif->id]);
        $this->user('Ayşe Kaya', 'ayse@deltaotel.test', UserRole::Client, $delta);
    }

    private function user(string $name, string $email, UserRole $role, ?Customer $customer = null): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'password' => self::PASSWORD,
            'role' => $role,
            'customer_id' => $customer?->id,
        ]);
    }
}
