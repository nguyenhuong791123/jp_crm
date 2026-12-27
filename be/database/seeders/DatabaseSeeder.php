<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            OptionSeeder::class,
            WorkflowSeeder::class,
            BusinessFlowSeeder::class,
            ServerSettingSeeder::class,
            ClassroomSeeder::class,
            DemoDataSeeder::class,
        ]);
    }
}
