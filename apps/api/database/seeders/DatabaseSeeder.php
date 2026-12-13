<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Demo staff accounts have well-known passwords, so they are created
        // only when asked for explicitly (local development, demos).
        if (!config('gym.seed_demo')) {
            $this->command?->warn('Skipping demo accounts. Set SEED_DEMO=true to create them.');

            return;
        }

        $this->call([
            PegawaiSeeder::class,
        ]);
    }
}
