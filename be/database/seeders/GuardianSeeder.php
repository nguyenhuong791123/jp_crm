<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Guardian;
use App\Models\Student;

class GuardianSeeder extends Seeder
{
    public function run(): void
    {
        if (Guardian::count() > 0) return;

        $lastNames = ['石川', '中村', '渡辺', '小林', '加藤', '吉田', '山本', '佐々木', '山口', '松本', '井上', '木村', '清水', '林', '近藤', '斎藤', '岡田', '橋本', '長谷川', '村田'];
        $firstNames = ['恵美', '美咲', '由美', '理沙', '幸子', '美奈子', '裕子', '明子', '純子', '智子', '誠', '浩二', '健太', '雅之', '達也', '拓也', '隆', '修', '聡', '博'];
        $lastNamesK = ['イシカワ', 'ナカムラ', 'ワタナベ', 'コバヤシ', 'カトウ', 'ヨシダ', 'ヤマモト', 'ササキ', 'ヤマグチ', 'マツモト', 'イノウエ', 'キムラ', 'シミズ', 'ハヤシ', 'コンドウ', 'サイトウ', 'オカダ', 'ハシモト', 'ハセガワ', 'ムラタ'];
        $firstNamesK = ['エミ', 'ミサキ', 'ユミ', 'リサ', 'サチコ', 'ミナコ', 'ユウコ', 'アキコ', 'ジュンコ', 'トモコ', 'マコト', 'コウジ', 'ケンタ', 'マサユキ', 'タツヤ', 'タクヤ', 'タカシ', 'オサム', 'サトシ', 'ヒロシ'];
        $schools = ['渋谷校', '自由が丘校', '吉祥寺校', '二子玉川校', '目黒校'];
        $consentStatuses = ['consented', 'consented', 'consented', 'registered', 'consent_revoked', 'deletion_requested'];
        $consentMethods = ['書面（入会時同意書）', 'システム上（電子同意）', 'メール返信による同意'];

        $students = Student::inRandomOrder()->get();
        mt_srand(200);

        for ($i = 1; $i <= 100; $i++) {
            $li = ($i - 1) % count($lastNames);
            $fi = ($i - 1) % count($firstNames);
            $consentStatus = $consentStatuses[$i % count($consentStatuses)];
            $school = $schools[$i % count($schools)];

            $guardian = Guardian::create([
                'guardian_code' => 'GRD-' . now()->format('Y') . '-' . str_pad($i, 5, '0', STR_PAD_LEFT),
                'last_name' => $lastNames[$li],
                'first_name' => $firstNames[$fi],
                'last_name_kana' => $lastNamesK[$li],
                'first_name_kana' => $firstNamesK[$fi],
                'relationship' => $fi < 10 ? '母' : '父',
                'language' => '日本語',
                'school' => $school,
                'phone_primary' => '090-' . str_pad($i * 2345 % 10000, 4, '0', STR_PAD_LEFT) . '-' . str_pad($i * 6789 % 10000, 4, '0', STR_PAD_LEFT),
                'email_primary' => $lastNames[$li] . '_' . $i . '@example.com',
                'postal_code' => '150-' . str_pad(($i * 7) % 10000, 4, '0', STR_PAD_LEFT),
                'prefecture' => '東京都',
                'address_line1' => '渋谷区道玄坂' . $i . '-' . ($i % 15 + 1),
                'contact_preference' => $i % 4 === 0 ? 'メール優先' : ($i % 4 === 1 ? '電話優先' : 'どちらでも可'),
                'line_linked' => $i % 3 === 0,
                'consent_status' => $consentStatus,
                'consent_method' => in_array($consentStatus, ['consented']) ? $consentMethods[$i % count($consentMethods)] : null,
                'consent_date' => in_array($consentStatus, ['consented']) ? now()->subMonths(rand(1, 12))->toDateString() : null,
                'consent_staff_id' => in_array($consentStatus, ['consented']) ? rand(1, 4) : null,
                'deletion_requested_at' => $consentStatus === 'deletion_requested' ? now()->subDays(rand(1, 30))->toDateString() : null,
                'notes' => $i % 5 === 0 ? 'メール返信は48時間以内を希望' : null,
                'registered_by' => rand(1, 4),
                'state_version' => 1,
            ]);

            // 生徒と紐付け
            if ($students->isNotEmpty()) {
                $student = $students[($i - 1) % $students->count()];
                $guardian->students()->attach($student->id, ['is_primary' => true]);
            }
        }
    }
}