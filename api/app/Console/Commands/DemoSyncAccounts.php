<?php

namespace App\Console\Commands;

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

#[Signature('demo:sync-accounts')]
#[Description('Align demo accounts with the seeder (name, avatar) and DEMO_PASSWORD (password). Runs on every container start.')]
class DemoSyncAccounts extends Command
{
    public function handle(): int
    {
        $password = DemoSeeder::password();

        $users = User::query()->whereIn('email', array_keys(DemoSeeder::ACCOUNTS))->get();
        foreach ($users as $user) {
            if ($password === null) {
                if (Hash::check('test-only-demo-password', $user->password)) {
                    $user->password = bin2hex(random_bytes(32));
                    $user->save();
                }

                continue;
            }

            $user->name = DemoSeeder::ACCOUNTS[$user->email];
            $user->avatar_url = DemoSeeder::AVATARS[$user->email];
            if (! Hash::check($password, $user->password)) {
                $user->password = $password;
            }
            $user->save();
        }

        $this->info("Demo accounts synced: {$users->count()}.");

        return self::SUCCESS;
    }
}
