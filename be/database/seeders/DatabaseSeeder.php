<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            WorkflowSeeder::class,
            BusinessFlowSeeder::class,
            OptionSeeder::class,
            ServerSettingSeeder::class,
            UserSeeder::class,
            StudentSeeder::class,
            GuardianSeeder::class,
        ]);
    }
}