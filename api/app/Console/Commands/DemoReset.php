<?php

namespace App\Console\Commands;

use Database\Seeders\DemoSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('demo:reset {--force : Allow running in production}')]
#[Description('Drop all tables and reload the demo data.')]
class DemoReset extends Command
{
    public function handle(): int
    {
        if ($this->laravel->isProduction() && ! $this->option('force')) {
            $this->error('Refusing to reset a production database without --force.');

            return self::FAILURE;
        }

        if (DemoSeeder::password() === null) {
            $this->error('Configure DEMO_PASSWORD before resetting demo data.');

            return self::FAILURE;
        }

        return $this->call('migrate:fresh', ['--seed' => true, '--force' => true]);
    }
}
