<?php

namespace App\Console\Commands;

use Database\Seeders\DemoSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

#[Signature('demo:reset {--force : Allow running in production} {--once= : Reset only if this token has not been applied yet}')]
#[Description('Drop all tables and reload the demo data.')]
class DemoReset extends Command
{
    private const TOKEN_KEY = 'demo:reset-token';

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

        // A container restarts on every cold start; the token makes a reset happen once per new value.
        $token = trim((string) $this->option('once'));

        if ($token !== '' && Cache::get(self::TOKEN_KEY) === $token) {
            $this->info('Demo data already reset for this token, skipping.');

            return self::SUCCESS;
        }

        $result = $this->call('migrate:fresh', ['--seed' => true, '--force' => true]);

        if ($result === self::SUCCESS && $token !== '') {
            Cache::forever(self::TOKEN_KEY, $token);
        }

        return $result;
    }
}
