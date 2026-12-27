<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class UserFactory extends Factory
{
    public function definition(): array
    {
        static $counter = 1000;
        $counter++;
        return [
            'user_code' => 'USR-' . str_pad($counter, 5, '0', STR_PAD_LEFT),
            'last_name_kanji' => $this->faker->lastName(),
            'first_name_kanji' => $this->faker->firstName(),
            'last_name_kana' => 'テスト',
            'first_name_kana' => 'ユーザー',
            'email' => $this->faker->unique()->safeEmail(),
            'role' => 'staff',
            'branch_id' => '渋谷校',
            'status' => 'active',
            'mfa_enabled' => false,
            'notify_email' => true,
            'notify_in_app' => true,
            'locale' => 'ja',
            'timezone' => 'Asia/Tokyo',
            'state_version' => 1,
        ];
    }
}