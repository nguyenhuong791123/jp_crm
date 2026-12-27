<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Student;
use App\Models\Attendance;
use App\Models\TestScore;
use App\Models\CourseTransition;
use Carbon\Carbon;

class StudentSeeder extends Seeder
{
    public function run(): void
    {
        if (Student::count() > 0) return;

        $lastNames = ['佐藤', '鈴木', '高橋', '田中', '伊藤', '渡辺', '山本', '中村', '小林', '加藤', '吉田', '山田', '松本', '井上', '木村', '林', '斎藤', '清水', '山口', '阿部'];
        $firstNames = ['凛', '蒼空', '莉央', '陽菜', '結衣', '悠真', '颯太', '大翔', '陸', '翔', '心春', '咲希', '美空', '葵', '朱里', '海斗', '蓮', '湊', '拓海', '陽斗'];
        $firstNamesK = ['リン', 'ソラ', 'リオ', 'ハルナ', 'ユイ', 'ユウマ', 'ソウタ', 'ヒロト', 'リク', 'カケル', 'コハル', 'サキ', 'ミソラ', 'アオイ', 'アカリ', 'カイト', 'レン', 'ミナト', 'タクミ', 'ハルト'];
        $lastNamesK = ['サトウ', 'スズキ', 'タカハシ', 'タナカ', 'イトウ', 'ワタナベ', 'ヤマモト', 'ナカムラ', 'コバヤシ', 'カトウ', 'ヨシダ', 'ヤマダ', 'マツモト', 'イノウエ', 'キムラ', 'ハヤシ', 'サイトウ', 'シミズ', 'ヤマグチ', 'アベ'];
        $courses = ['英語塾 J PREP', 'J PREP Kids', 'J PREP A+', 'Sunnyside International Kindergarten'];
        $branches = ['渋谷校', '自由が丘校', '吉祥寺校', '二子玉川校', '目黒校'];
        $grades = ['小学3年生', '小学4年生', '小学5年生', '小学6年生', '中学1年生', '中学2年生', '中学3年生', '高校1年生', '高校2年生', '年少（3歳）', '年中（4歳）', '年長（5歳）'];
        $statuses = ['active', 'active', 'active', 'active', 'active', 'trial_applied', 'trial_done', 'enrolled', 'suspended', 'withdrawn', 'graduated'];
        $levels = ['Level 1（CEFR A1相当）', 'Level 2（CEFR A2相当）', 'Level 3（CEFR B1相当）', 'Level 4（CEFR B1+相当）', 'Level 5（CEFR B2相当）'];
        $guardianNames = ['鈴木 恵子', '田中 美咲', '高橋 由美', '伊藤 理沙', '山田 幸子', '佐藤 美奈子', '石川 恵美', '渡辺 裕子', '加藤 明子', '中村 純子'];
        $instructors = [1, 2, 3, 4]; // ユーザーIDは1〜4

        mt_srand(100);

        for ($i = 1; $i <= 120; $i++) {
            $li = ($i - 1) % count($lastNames);
            $fi = ($i - 1) % count($firstNames);
            $course = $courses[$i % count($courses)];
            $branch = $branches[$i % count($branches)];
            $status = $statuses[$i % count($statuses)];
            $grade = $grades[$i % count($grades)];
            $dob = Carbon::now()->subYears(rand(5, 17))->subDays(rand(0, 365))->toDateString();
            $enrollDate = Carbon::now()->subMonths(rand(1, 24))->startOfMonth()->toDateString();
            $attendanceRate = $status === 'active' ? rand(60, 100) : ($status === 'suspended' ? rand(50, 70) : rand(70, 100));
            $fee = $course === 'Sunnyside International Kindergarten' ? 110000 : ($course === 'J PREP A+' ? 66000 : ($course === 'J PREP Kids' ? 33000 : 38500));

            $student = Student::create([
                'student_code' => 'STU-' . str_pad($i, 5, '0', STR_PAD_LEFT),
                'last_name' => $lastNames[$li],
                'first_name' => $firstNames[$fi],
                'last_name_kana' => $lastNamesK[$li],
                'first_name_kana' => $firstNamesK[$fi],
                'date_of_birth' => $dob,
                'gender' => $i % 3 === 0 ? '男性' : ($i % 3 === 1 ? '女性' : '回答しない'),
                'school_grade' => $grade,
                'course' => $course,
                'school_branch' => $branch,
                'primary_instructor_id' => $instructors[$i % count($instructors)],
                'enrollment_start_date' => $enrollDate,
                'current_level' => $levels[$i % count($levels)],
                'monthly_fee' => $fee,
                'billing_cycle' => '毎月1日',
                'guardian_name' => $guardianNames[$i % count($guardianNames)],
                'guardian_relation' => $i % 2 === 0 ? '母' : '父',
                'phone_primary' => '090-' . str_pad($i * 1234 % 10000, 4, '0', STR_PAD_LEFT) . '-' . str_pad($i * 5678 % 10000, 4, '0', STR_PAD_LEFT),
                'guardian_email' => 'parent_' . $i . '@example.com',
                'line_contact' => $i % 3 === 0 ? '登録済' : '未登録',
                'postal_code' => '150-' . str_pad($i % 10000, 4, '0', STR_PAD_LEFT),
                'prefecture' => '東京都',
                'address_line1' => '渋谷区道玄坂' . $i . '-' . ($i % 20 + 1),
                'privacy_consent_status' => $i % 10 === 0 ? '未確認' : '同意済',
                'privacy_consent_date' => Carbon::parse($enrollDate)->addDays(3)->toDateString(),
                'status' => $status,
                'attendance_rate' => (float)$attendanceRate,
                'last_lesson_date' => $status === 'active' ? Carbon::now()->subDays(rand(0, 14))->toDateString() : null,
                'short_term_goal' => '英検2級取得',
                'long_term_goal' => '海外大学進学',
                'state_version' => 1,
            ]);

            // 出欠データ（過去3ヶ月）
            for ($w = 1; $w <= 12; $w++) {
                $lessonDate = Carbon::now()->subWeeks($w)->startOfWeek()->addDays($i % 5);
                $present = rand(1, 100) <= $attendanceRate;
                Attendance::create([
                    'student_id' => $student->id,
                    'lesson_date' => $lessonDate->toDateString(),
                    'lesson_name' => $course . ' レッスン#' . $w,
                    'status' => $present ? 'present' : 'absent',
                    'absence_reason' => !$present ? '体調不良' : null,
                ]);
            }

            // テスト成績（過去6ヶ月）
            for ($t = 1; $t <= 3; $t++) {
                TestScore::create([
                    'student_id' => $student->id,
                    'test_name' => '月次確認テスト#' . $t,
                    'test_date' => Carbon::now()->subMonths($t)->toDateString(),
                    'score' => rand(50, 100),
                    'max_score' => 100,
                    'deviation_score' => rand(45, 70),
                    'comment' => 'スピーキングが向上しています',
                ]);
            }

            // コース変遷履歴（一部）
            if ($i % 15 === 0) {
                CourseTransition::create([
                    'student_id' => $student->id,
                    'transition_number' => 1,
                    'transition_date' => Carbon::now()->subMonths(6)->toDateString(),
                    'from_course' => 'J PREP Kids',
                    'to_course' => $course,
                    'from_class' => '渋谷校 月曜 16:00クラス',
                    'to_class' => $branch . ' レギュラークラス',
                    'reason' => '年齢・レベルアップによりコース移行',
                    'processed_by' => '田中 誠',
                ]);
            }
        }
    }
}