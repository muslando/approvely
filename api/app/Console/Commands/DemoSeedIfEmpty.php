<?php

namespace App\Console\Commands;

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('demo:seed-if-empty')]
#[Description('Seed demo accounts and contents on a fresh database (runs on every container start).')]
class DemoSeedIfEmpty extends Command
{
    public function handle(): int
    {
        if (User::query()->exists()) {
            $this->info('Users exist, skipping demo seed.');

            return self::SUCCESS;
        }

        $this->call('db:seed', ['--class' => DemoSeeder::class, '--force' => true]);

        return self::SUCCESS;
    }
}
