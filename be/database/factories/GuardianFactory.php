<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class GuardianFactory extends Factory
{
    public function definition(): array
    {
        static $counter = 9000;
        $counter++;
        return [
            'guardian_code' => 'GRD-2026-' . str_pad($counter, 5, '0', STR_PAD_LEFT),
            'last_name' => 'テスト',
            'first_name' => '保護者',
            'last_name_kana' => 'テスト',
            'first_name_kana' => 'ホゴシャ',
            'relationship' => '母',
            'school' => '渋谷校',
            'phone_primary' => '090-9999-9999',
            'email_primary' => 'guardian_' . $counter . '@example.com',
            'consent_status' => 'registered',
            'line_linked' => false,
            'registered_by' => 1,
            'state_version' => 1,
        ];
    }
}