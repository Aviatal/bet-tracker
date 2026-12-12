<?php

namespace App\Console\Commands;

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class DemoResetCommand extends Command
{
    protected $signature = 'demo:reset';

    protected $description = 'Kasuje bazę i wypełnia ją od nowa fikcyjnymi danymi (tylko tryb demo)';

    public function handle(): int
    {
        if (! config('demo.enabled')) {
            $this->error('Tryb demo jest wyłączony (DEMO_MODE), nic nie zostało zmienione.');

            return self::FAILURE;
        }

        // Drugi bezpiecznik: inne konta oznaczają, że to raczej prawdziwa baza.
        if (Schema::hasTable('users') && User::query()->where('email', '!=', config('demo.email'))->exists()) {
            $this->error('W bazie są konta inne niż demo, nic nie zostało zmienione.');

            return self::FAILURE;
        }

        return $this->call('migrate:fresh', ['--seeder' => DemoSeeder::class, '--force' => true]);
    }
}
