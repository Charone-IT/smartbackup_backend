<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with a demo account and sample files.
     */
    public function run(): void
    {
        $this->call(DemoSeeder::class);
    }
}
