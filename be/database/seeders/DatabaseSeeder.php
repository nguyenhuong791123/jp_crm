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
            InstructorSeeder::class,
            StudentSeeder::class,
            EnrollmentSeeder::class,
            AttendanceSeeder::class,
            InquirySeeder::class,
            LessonScheduleSeeder::class,
            GradeSeeder::class,
            BillingSeeder::class,
            ReenrollSeeder::class,
        ]);
    }
}