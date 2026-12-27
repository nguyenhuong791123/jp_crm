<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class StudentFactory extends Factory
{
    public function definition(): array
    {
        static $counter = 9000;
        $counter++;
        return [
            'student_code' => 'STU-' . str_pad($counter, 5, '0', STR_PAD_LEFT),
            'last_name' => '田中',
            'first_name' => 'テスト',
            'last_name_kana' => 'タナカ',
            'first_name_kana' => 'テスト',
            'date_of_birth' => '2013-04-01',
            'school_grade' => '中学1年生',
            'course' => '英語塾 J PREP',
            'school_branch' => '渋谷校',
            'monthly_fee' => 38500,
            'guardian_name' => '田中 花子',
            'phone_primary' => '090-0000-0000',
            'guardian_email' => 'test@example.com',
            'status' => 'active',
            'attendance_rate' => 85.0,
            'privacy_consent_status' => '同意済',
            'state_version' => 1,
        ];
    }
}