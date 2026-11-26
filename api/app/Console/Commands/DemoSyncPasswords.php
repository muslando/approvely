<?php

namespace App\Console\Commands;

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

#[Signature('demo:sync-passwords')]
#[Description('Set the demo accounts\' password to DEMO_PASSWORD (runs on every container start).')]
class DemoSyncPasswords extends Command
{
    public function handle(): int
    {
        $password = (string) config('demo.password');

        $users = User::query()->whereIn('email', DemoSeeder::EMAILS)->get();
        foreach ($users as $user) {
            if (! Hash::check($password, $user->password)) {
                $user->forceFill(['password' => $password])->save();
            }
        }

        $this->info("Demo passwords synced for {$users->count()} account(s).");

        return self::SUCCESS;
    }
}
