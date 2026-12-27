<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Student;
use App\Models\Enrollment;
use App\Models\Inquiry;
use App\Models\Attendance;
use App\Models\Billing;
use App\Models\Instructor;
use App\Models\Grade;
use App\Models\LessonSchedule;

class DemoDataSeeder extends Seeder
{
    // 実行済みかチェック（再起動で重複しない）
    public function run(): void
    {
        if (Student::count() >= 100) {
            $this->command->info('デモデータは既に投入済みです。スキップします。');
            return;
        }

        $this->command->info('デモデータを投入中...');
        $this->seedInstructors();
        $this->seedStudents();
        $this->seedEnrollments();
        $this->seedInquiries();
        $this->seedAttendances();
        $this->seedBillings();
        $this->seedGrades();
        $this->seedLessonSchedules();
        $this->command->info('デモデータの投入が完了しました。');
    }

    private function seedInstructors(): void
    {
        if (Instructor::count() > 0) return;

        $instructors = [
            ['山田 太郎', 'ヤマダ タロウ', '男性', '1985-04-15', '日本', '日本語', '渋谷校', 'アルバイト'],
            ['鈴木 花子', 'スズキ ハナコ', '女性', '1990-08-20', '日本', '日本語', '渋谷校', '正社員'],
            ['田中 誠', 'タナカ マコト', '男性', '1988-03-10', '日本', '日本語', '自由が丘校', '契約社員'],
            ['Johnson Mike', 'ジョンソン マイク', '男性', '1982-11-05', 'アメリカ', '英語', '渋谷校', '業務委託'],
            ['Smith Sarah', 'スミス サラ', '女性', '1991-07-18', 'イギリス', '英語', '自由が丘校', '業務委託'],
            ['Brown Emily', 'ブラウン エミリー', '女性', '1989-02-25', 'オーストラリア', '英語', '吉祥寺校', '業務委託'],
            ['Wilson James', 'ウィルソン ジェームス', '男性', '1986-09-12', 'カナダ', '英語', '横浜校', '業務委託'],
            ['Davis Chris', 'デイビス クリス', '男性', '1993-05-30', 'アメリカ', '英語', '二子玉川校', '業務委託'],
            ['佐藤 美穂', 'サトウ ミホ', '女性', '1987-12-08', '日本', '日本語', '吉祥寺校', '正社員'],
            ['高橋 健一', 'タカハシ ケンイチ', '男性', '1983-06-22', '日本', '日本語', '横浜校', '契約社員'],
        ];

        $year = now()->format('Y');
        foreach ($instructors as $i => $ins) {
            Instructor::create([
                'instructor_code' => sprintf('INS-%s-%05d', $year, $i + 1),
                'name_kanji' => $ins[0],
                'name_kana' => $ins[1],
                'gender' => $ins[2],
                'birth_date' => $ins[3],
                'nationality' => $ins[4],
                'native_language' => $ins[5],
                'employment_type' => $ins[7],
                'joined_date' => now()->subMonths(rand(6, 36))->format('Y-m-d'),
                'hourly_rate' => rand(1500, 3500),
                'email' => 'instructor' . ($i + 1) . '@jprep.co.jp',
                'mobile_phone' => '090-' . rand(1000, 9999) . '-' . rand(1000, 9999),
                'postal_code' => '150-00' . rand(10, 99),
                'address' => '東京都渋谷区' . ['道玄坂', '神南', '宇田川町'][rand(0, 2)] . rand(1, 5) . '-' . rand(1, 20),
                'emergency_contact_name' => '緊急連絡先',
                'emergency_contact_phone' => '03-' . rand(1000, 9999) . '-' . rand(1000, 9999),
                'assigned_schools' => [$ins[6]],
                'primary_school' => $ins[6],
                'subjects' => ['英語'],
                'target_grades' => ['小学生', '中学生', '高校生'],
                'status' => '稼働中',
                'available_days' => ['月曜日', '火曜日', '水曜日', '木曜日', '金曜日', '土曜日'],
                'available_time_start' => '15:00',
                'available_time_end' => '21:00',
                'responsible_manager' => '山田 本部管理者',
                'privacy_consent' => true,
                'active_classes' => rand(2, 8),
                'monthly_lessons' => rand(8, 32),
                'avg_rating' => round(rand(380, 500) / 100, 1),
                'tax_category' => '甲',
                'state_version' => 1,
            ]);
        }
    }

    private function seedStudents(): void
    {
        if (Student::count() >= 100) return;

        $lastNames = ['田中', '鈴木', '佐藤', '高橋', '伊藤', '渡辺', '山本', '中村', '小林', '加藤',
                      '吉田', '山田', '松本', '井上', '木村', '林', '斎藤', '清水', '山口', '阿部',
                      '池田', '橋本', '山崎', '石川', '前田', '藤田', '後藤', '小川', '岡田', '村上'];
        $firstNames = ['陽太', '蓮', '大翔', '悠真', '湊', '陽向', '朝陽', '颯', '翔', '樹',
                       '葵', '陽菜', '結菜', '莉子', '美咲', '花', '凛', '紬', '愛', '心'];
        $firstNamesKana = ['ヨウタ', 'レン', 'ヒロト', 'ユウマ', 'ミナト', 'ヒナタ', 'アサヒ', 'ソウ', 'ショウ', 'イツキ',
                           'アオイ', 'ヒナ', 'ユイナ', 'リコ', 'ミサキ', 'ハナ', 'リン', 'ツムギ', 'アイ', 'ミコ'];
        $lastNamesKana = ['タナカ', 'スズキ', 'サトウ', 'タカハシ', 'イトウ', 'ワタナベ', 'ヤマモト', 'ナカムラ', 'コバヤシ', 'カトウ',
                          'ヨシダ', 'ヤマダ', 'マツモト', 'イノウエ', 'キムラ', 'ハヤシ', 'サイトウ', 'シミズ', 'ヤマグチ', 'アベ',
                          'イケダ', 'ハシモト', 'ヤマザキ', 'イシカワ', 'マエダ', 'フジタ', 'ゴトウ', 'オガワ', 'オカダ', 'ムラカミ'];
        $campuses = ['渋谷校', '自由が丘校', '吉祥寺校', '横浜校', '二子玉川校', 'あざみ野校'];
        $brands = ['英語塾 J PREP', 'J PREP Kids', 'J PREP A+'];
        $grades = ['小1', '小2', '小3', '小4', '小5', '小6', '中1', '中2', '中3', '高1', '高2', '高3'];
        $statuses = ['受講中', '受講中', '受講中', '受講中', '受講中', '体験申込', '体験済', '入塾手続き中', '休会', '退会'];
        $courses = ['J PREP英語コース', 'J PREP英検コース', 'J PREPキッズコース', 'J PREP A+コース'];
        $levels = ['英検5級', '英検4級', '英検3級', '英検準2級', '英検2級'];
        $staffList = ['高橋 美咲', '伊藤 拓也', '佐々木 恵', '山本 健太', '渡辺 真由子'];
        $guardianRelations = ['父', '母'];

        $year = now()->format('Y');
        for ($i = 1; $i <= 120; $i++) {
            $liIdx = ($i - 1) % count($lastNames);
            $fnIdx = ($i - 1) % count($firstNames);
            $ln = $lastNames[$liIdx];
            $fn = $firstNames[$fnIdx];
            $lnk = $lastNamesKana[$liIdx];
            $fnk = $firstNamesKana[$fnIdx];
            $campus = $campuses[$i % count($campuses)];
            $brand = $brands[$i % count($brands)];
            $grade = $grades[$i % count($grades)];
            $status = $statuses[$i % count($statuses)];
            $course = $courses[$i % count($courses)];
            $level = $levels[$i % count($levels)];
            $staff = $staffList[$i % count($staffList)];

            $birthYear = now()->year - (6 + ($i % 12));
            $enrolledDate = $status === '受講中' ? now()->subMonths(rand(1, 36))->format('Y-m-d') : null;

            Student::create([
                'student_id' => sprintf('STU-%s-%04d', $year, $i),
                'last_name' => $ln,
                'first_name' => $fn,
                'last_name_kana' => $lnk,
                'first_name_kana' => $fnk,
                'gender' => $i % 2 === 0 ? '男性' : '女性',
                'birth_date' => sprintf('%04d-%02d-%02d', $birthYear, rand(1, 12), rand(1, 28)),
                'grade' => $grade,
                'status' => $status,
                'brand' => $brand,
                'campus' => $campus,
                'trial_date' => now()->subMonths(rand(2, 6))->format('Y-m-d'),
                'enrolled_date' => $enrolledDate,
                'postal_code' => '150-00' . rand(10, 99),
                'prefecture' => $i % 5 === 0 ? '神奈川県' : '東京都',
                'city' => ['渋谷区', '目黒区', '武蔵野市', '世田谷区', '横浜市青葉区'][$i % 5],
                'address_detail' => '丁目' . rand(1, 5) . '-' . rand(1, 20),
                'guardian1_name' => $ln . ' ' . ($i % 2 === 0 ? '父親' : '母親'),
                'guardian1_name_kana' => $lnk . ' ' . ($i % 2 === 0 ? 'チチオヤ' : 'ハハオヤ'),
                'guardian1_relation' => $guardianRelations[$i % 2],
                'guardian1_phone' => '090-' . rand(1000, 9999) . '-' . rand(1000, 9999),
                'guardian1_email' => strtolower($lnk) . ($i) . '@example.com',
                'guardian1_is_emergency' => true,
                'course' => $course,
                'english_level' => $level,
                'lead_source' => ['Webサイト問い合わせ', '電話問い合わせ', '保護者紹介', '在籍生徒紹介', 'SNS広告'][$i % 5],
                'monthly_fee' => [22000, 24000, 26000, 28000, 30000][$i % 5],
                'payment_method' => ['口座振替', 'クレジットカード', '銀行振込'][$i % 3],
                'consent_date' => now()->subMonths(rand(1, 24))->format('Y-m-d'),
                'staff' => $staff,
                'last_contact' => now()->subDays(rand(1, 30))->format('Y-m-d'),
                'state_version' => 1,
            ]);
        }
    }

    private function seedEnrollments(): void
    {
        if (Enrollment::count() >= 100) return;

        $campuses = ['渋谷校', '自由が丘校', '吉祥寺校', '横浜校', '二子玉川校'];
        $brands = ['英語塾 J PREP', 'J PREP Kids', 'J PREP A+'];
        $courses = ['J PREP英語コース', 'J PREP英検コース', 'J PREPキッズコース'];
        $statuses = ['active', 'active', 'active', 'trial', 'trial_done', 'applying', 'suspended', 'withdrawn', 'graduated'];
        $grades = ['小1', '小2', '小3', '小4', '小5', '小6', '中1', '中2', '中3', '高1', '高2'];
        $staffList = ['高橋 美咲', '伊藤 拓也', '佐々木 恵', '山本 健太'];
        $lastNames = ['田中', '鈴木', '佐藤', '高橋', '伊藤', '渡辺', '山本', '中村', '小林', '加藤'];
        $firstNames = ['陽太', '蓮', '大翔', '悠真', '湊', '葵', '陽菜', '結菜', '莉子', '美咲'];

        $year = now()->format('Y');
        for ($i = 1; $i <= 120; $i++) {
            $li = ($i - 1) % count($lastNames);
            $fi = ($i - 1) % count($firstNames);
            $status = $statuses[$i % count($statuses)];
            $campus = $campuses[$i % count($campuses)];
            $brand = $brands[$i % count($brands)];
            $contractDate = now()->subMonths(rand(1, 24))->format('Y-m-d');
            $trialDate = now()->subMonths(rand(2, 26))->format('Y-m-d');

            Enrollment::create([
                'contract_no' => sprintf('ENR-%s-%05d', $year, $i),
                'brand' => $brand,
                'campus' => $campus,
                'course' => $courses[$i % count($courses)],
                'inquiry_channel' => ['電話', 'メール', 'Web', '来校'][$i % 4],
                'student_last_name' => $lastNames[$li],
                'student_first_name' => $firstNames[$fi],
                'student_last_name_kana' => 'タナカ',
                'student_first_name_kana' => 'ヨウタ',
                'student_birthdate' => sprintf('%04d-%02d-%02d', now()->year - (8 + $i % 10), rand(1, 12), rand(1, 28)),
                'grade' => $grades[$i % count($grades)],
                'guardian_last_name' => $lastNames[$li],
                'guardian_first_name' => $i % 2 === 0 ? '父' : '母',
                'guardian_relation' => $i % 2 === 0 ? '父' : '母',
                'guardian_email' => 'guardian' . $i . '@example.com',
                'guardian_mobile' => '090-' . rand(1000, 9999) . '-' . rand(1000, 9999),
                'postal_code' => '150-00' . rand(10, 99),
                'prefecture' => $i % 4 === 0 ? '神奈川県' : '東京都',
                'address' => '渋谷区道玄坂' . rand(1, 5) . '-' . rand(1, 20),
                'trial_date' => $trialDate,
                'trial_instructor' => 'Johnson Mike',
                'contract_date' => $contractDate,
                'start_date' => $status === 'active' ? $contractDate : null,
                'monthly_fee' => [22000, 24000, 26000, 28000, 30000][$i % 5],
                'enrollment_fee_base' => 33000,
                'enrollment_fee_final' => [33000, 16500, 0][$i % 3],
                'special_condition' => ['なし', 'なし', 'なし', '兄弟割引（入会金50%減額）', '入会金免除'][$i % 5],
                'staff' => $staffList[$i % count($staffList)],
                'campus_approver' => in_array($status, ['active', 'suspended', 'graduated', 'withdrawn']) ? '渋谷校 校舎長 前田' : null,
                'campus_approved_at' => in_array($status, ['active', 'suspended', 'graduated', 'withdrawn']) ? now()->subMonths(rand(1, 6)) : null,
                'exit_confirmed_date' => $status === 'withdrawn' ? now()->subMonths(rand(1, 3))->format('Y-m-d') : null,
                'withdrawal_reason' => $status === 'withdrawn' ? ['一時的な都合（家庭事情）', '費用負担', '海外転居・転勤'][$i % 3] : null,
                'privacy_consent_flag' => true,
                'status' => $status,
                'state_version' => 1,
            ]);
        }
    }

    private function seedInquiries(): void
    {
        if (Inquiry::count() >= 100) return;

        $campuses = ['渋谷校', '自由が丘校', '吉祥寺校', '横浜校', '二子玉川校'];
        $types = ['入塾・体験相談', '欠席・振替連絡', '定期面談', '進路・学習相談', '料金・手続き相談', 'クレーム・重要連絡', '再入塾相談'];
        $channels = ['電話（CTI）', 'メール', '対面・来校', 'Webフォーム', 'オンライン面談'];
        $priorities = ['通常', '通常', '通常', '高（当日中）', '緊急（即対応）'];
        $statuses = ['open', 'open', 'in_progress', 'in_progress', 'closed', 'closed', 'escalated'];
        $guardianNames = ['田中 花子', '鈴木 恵美', '佐藤 明子', '高橋 裕子', '伊藤 由美', '渡辺 幸子', '山本 和子', '中村 京子', '小林 晴美', '加藤 礼子'];
        $studentNames = ['田中 陽太', '鈴木 蓮', '佐藤 大翔', '高橋 悠真', '伊藤 湊', '渡辺 葵', '山本 陽菜', '中村 結菜', '小林 莉子', '加藤 美咲'];
        $contents = [
            '体験レッスンの予約をしたいのですが、来週の土曜日は空いていますか？',
            '先週から子どもが英語に興味を持ち始めたので、見学させていただけますか？',
            '月謝の引き落としがされていないようなので確認をお願いします。',
            '先生の変更をお願いしたいのですが、どうすればよいでしょうか？',
            '夏期講習の申し込みはいつから始まりますか？',
            '子どもが急に発熱してしまい、今日のレッスンを欠席します。',
            '英検3級を目指しているのですが、どのコースが最適ですか？',
            '兄弟で入塾した場合の割引制度について教えていただけますか？',
            '振替レッスンの予約はどこからできますか？',
            '進路相談をしたいのですが、個別面談の予約をお願いします。',
        ];
        $assignees = ['高橋 美咲', '伊藤 拓也', '佐々木 恵', '山本 健太'];

        $year = now()->format('Y');
        for ($i = 1; $i <= 120; $i++) {
            $date = now()->subDays(rand(0, 90));
            $campus = $campuses[$i % count($campuses)];
            $status = $statuses[$i % count($statuses)];
            $gn = $guardianNames[$i % count($guardianNames)];
            $sn = $studentNames[$i % count($studentNames)];
            $month = $date->format('Y-m');

            Inquiry::create([
                'inquiry_id' => sprintf('INT-%s-%05d', $month, $i),
                'inquiry_datetime' => $date->toDateTimeString(),
                'campus' => $campus,
                'brand' => ['英語塾 J PREP', 'J PREP Kids', 'J PREP A+'][$i % 3],
                'inquiry_type' => $types[$i % count($types)],
                'channel' => $channels[$i % count($channels)],
                'priority' => $priorities[$i % count($priorities)],
                'status' => $status,
                'student_name' => $sn,
                'student_name_kana' => 'タナカ ヨウタ',
                'grade' => ['小3', '小4', '小5', '中1', '中2'][$i % 5],
                'guardian_name' => $gn,
                'guardian_phone' => '090-' . rand(1000, 9999) . '-' . rand(1000, 9999),
                'guardian_email' => 'guardian' . $i . '@example.com',
                'inquiry_content' => $contents[$i % count($contents)],
                'response_note' => $status === 'closed' ? '対応済み。保護者へメールにて回答しました。' : null,
                'next_action_date' => in_array($status, ['open', 'in_progress']) ? now()->addDays(rand(1, 7))->format('Y-m-d') : null,
                'assignee' => $assignees[$i % count($assignees)],
                'privacy_consent_confirmed' => true,
                'state_version' => 1,
            ]);
        }
    }

    private function seedAttendances(): void
    {
        if (Attendance::count() >= 100) return;

        $schools = ['渋谷校', '自由が丘校', '吉祥寺校', '横浜校', '二子玉川校'];
        $programs = ['J PREP英語コース', 'J PREP英検コース', 'J PREPキッズコース'];
        $statuses = ['attended', 'attended', 'attended', 'attended', 'absent', 'late', 'transfer_attended', 'online_attended'];
        $instructors = ['Johnson Mike', 'Smith Sarah', 'Brown Emily', 'Wilson James', 'Davis Chris'];
        $students = Student::limit(50)->get();

        if ($students->isEmpty()) return;

        $year = now()->format('Y');
        $seq = 1;
        for ($i = 0; $i < 150; $i++) {
            $student = $students[$i % $students->count()];
            $date = now()->subDays(rand(0, 60))->format('Y-m-d');
            $status = $statuses[$i % count($statuses)];
            $school = $schools[$i % count($schools)];
            $program = $programs[$i % count($programs)];

            // idempotency_key で重複チェック
            $ikey = 'att-' . $student->student_id . '-' . $date . '-' . ($i % 3);
            if (Attendance::where('idempotency_key', $ikey)->exists()) continue;

            Attendance::create([
                'student_id' => $student->student_id,
                'student_name' => $student->last_name . ' ' . $student->first_name,
                'lesson_date' => $date,
                'program' => $program,
                'lesson_name' => $program . ' レッスン' . rand(1, 50),
                'class_id' => 'CLS-' . sprintf('%03d', $i % 20 + 1),
                'school' => $school,
                'instructor' => $instructors[$i % count($instructors)],
                'status' => $status,
                'lesson_start_time' => ['15:00', '16:00', '17:00', '18:00', '19:00'][$i % 5],
                'lesson_end_time' => ['16:00', '17:00', '18:00', '19:00', '20:00'][$i % 5],
                'lesson_format' => ['対面', '対面', 'オンライン'][$i % 3],
                'absence_reason' => $status === 'absent' ? ['発熱・体調不良', '家庭の都合', '学校行事・遠足'][$i % 3] : null,
                'lesson_content_ja' => 'Unit' . rand(1, 20) . 'の文法・読解演習',
                'homework_ja' => 'P.' . rand(10, 100) . '問題1〜10を解く',
                'recorded_by' => ['高橋 美咲', '伊藤 拓也'][($i) % 2],
                'recorded_at' => now()->subDays(rand(0, 60))->toDateTimeString(),
                'alert_flag' => $status === 'absent' && rand(0, 3) === 0,
                'alert_message' => $status === 'absent' && rand(0, 3) === 0 ? '連続欠席アラート' : null,
                'follow_up_required' => rand(0, 4) === 0,
                'idempotency_key' => $ikey,
                'state_version' => 1,
            ]);
            $seq++;
        }
    }

    private function seedBillings(): void
    {
        if (Billing::count() >= 100) return;

        $schools = ['渋谷校', '自由が丘校', '吉祥寺校', '横浜校', '二子玉川校'];
        $statuses = ['draft', 'issued', 'issued', 'paid', 'paid', 'paid', 'partial', 'overdue'];
        $methods = ['口座振替', 'クレジットカード', '銀行振込'];
        $students = Student::limit(80)->get();

        if ($students->isEmpty()) return;

        $year = now()->format('Y');
        for ($i = 1; $i <= 120; $i++) {
            $student = $students[($i - 1) % $students->count()];
            $status = $statuses[$i % count($statuses)];
            $school = $schools[$i % count($schools)];
            $month = now()->subMonths($i % 3)->format('Y-m');
            $issuedDate = now()->subMonths($i % 3)->startOfMonth()->addDays(25)->format('Y-m-d');
            $dueDate = now()->subMonths($i % 3)->startOfMonth()->addDays(rand(28, 35))->format('Y-m-d');
            $tuition = [22000, 24000, 26000, 28000, 30000][$i % 5];
            $total = $tuition + ($i % 5 === 0 ? 33000 : 0);
            $paidAmount = $status === 'paid' ? $total : ($status === 'partial' ? (int)($total * 0.5) : 0);
            $method = $methods[$i % count($methods)];

            Billing::create([
                'invoice_no' => sprintf('INV-%s-%05d', $year, $i),
                'billing_month' => $month,
                'issued_date' => $issuedDate,
                'due_date' => $dueDate,
                'school' => $school,
                'student_id' => $student->id,
                'student_code' => $student->student_id,
                'course_name' => $student->course ?? 'J PREP英語コース',
                'guardian_name' => $student->guardian1_name,
                'guardian_tel' => $student->guardian1_phone,
                'guardian_email' => $student->guardian1_email,
                'tuition_fee' => $tuition,
                'enrollment_fee' => $i % 5 === 0 ? 33000 : 0,
                'material_fee' => 0,
                'seasonal_fee' => 0,
                'other_fee' => 0,
                'discount_amount' => 0,
                'total_amount' => $total,
                'payment_method' => $method,
                'paid_amount' => $paidAmount,
                'unpaid_amount' => $total - $paidAmount,
                'status' => $status,
                'auto_reminder_enabled' => in_array($status, ['issued', 'overdue']),
                'reminder_email' => $student->guardian1_email,
                'state_version' => 1,
            ]);
        }
    }

    private function seedGrades(): void
    {
        if (Grade::count() >= 100) return;

        $campuses = ['渋谷校', '自由が丘校', '吉祥寺校', '横浜校'];
        $examTypes = ['単語小テスト', 'Unitテスト', 'レベル判定テスト', '修了試験'];
        $modes = ['ペーパー', 'オンライン'];
        $pfStatuses = ['合格', '不合格', '採点中'];
        $gradingStatuses = ['採点済み', '未採点', '確定済み'];
        $students = Student::limit(60)->get();

        if ($students->isEmpty()) return;

        $year = now()->format('Y');
        for ($i = 1; $i <= 120; $i++) {
            $student = $students[($i - 1) % $students->count()];
            $campus = $campuses[$i % count($campuses)];
            $examType = $examTypes[$i % count($examTypes)];
            $maxScore = $examType === '単語小テスト' ? 100 : ($examType === 'Unitテスト' ? 50 : 100);
            $score = rand((int)($maxScore * 0.4), $maxScore);
            $passScore = (int)($maxScore * 0.7);

            Grade::create([
                'result_code' => sprintf('RES-%s-%05d', $year, $i),
                'schedule_code' => sprintf('ESCH-%s-%05d', $year, $i),
                'schedule_kind' => '本試験',
                'exam_type' => $examType,
                'exam_name' => $examType . ' Vol.' . rand(1, 20),
                'exam_level' => ['英検5級', '英検4級', '英検3級', '英検準2級', '英検2級'][$i % 5],
                'exam_mode' => $modes[$i % count($modes)],
                'campus' => $campus,
                'class_name' => 'クラス' . chr(65 + ($i % 5)),
                'exam_month' => now()->subMonths($i % 6)->format('Y-m'),
                'start_datetime' => now()->subMonths($i % 6)->addDays(rand(1, 28))->toDateTimeString(),
                'schedule_status' => '完了',
                'student_id' => $student->student_id,
                'student_name' => $student->last_name . ' ' . $student->first_name,
                'exam_date' => now()->subMonths($i % 6)->addDays(rand(1, 28))->format('Y-m-d'),
                'result_month' => now()->subMonths($i % 6)->format('Y-m'),
                'max_score' => $maxScore,
                'pass_score' => $passScore,
                'score' => $score,
                'pass_fail' => $score >= $passScore ? '合格' : '不合格',
                'grading_method' => '機械採点',
                'grading_status' => '確定済み',
                'grader' => ['高橋 美咲', '伊藤 拓也'][$i % 2],
                'confirmed_date' => now()->subDays(rand(1, 30))->format('Y-m-d'),
                'state_version' => 1,
            ]);
        }
    }

    private function seedLessonSchedules(): void
    {
        if (LessonSchedule::count() >= 50) return;

        $campuses = ['渋谷校', '自由が丘校', '吉祥寺校', '横浜校', '二子玉川校'];
        $programs = ['J PREP英語コース', 'J PREP英検コース', 'J PREPキッズコース'];
        $formats = ['対面', '対面', 'オンライン'];
        $instructors = ['INS-' . now()->format('Y') . '-00001', 'INS-' . now()->format('Y') . '-00002', 'INS-' . now()->format('Y') . '-00004'];
        $startTimes = ['15:00', '16:00', '17:00', '18:00', '19:00'];

        $year = now()->format('Y');
        for ($i = 1; $i <= 80; $i++) {
            $campus = $campuses[$i % count($campuses)];
            $program = $programs[$i % count($programs)];
            $startTime = $startTimes[$i % count($startTimes)];
            $endHour = (int)substr($startTime, 0, 2) + 1;
            $endTime = sprintf('%02d:00', $endHour);
            $date = now()->subDays(rand(-30, 60))->format('Y-m-d');

            LessonSchedule::create([
                'lesson_code' => sprintf('LSN-%s-%05d', $year, $i),
                'program' => $program,
                'course_id' => 'CRS-' . sprintf('%03d', $i % 10 + 1),
                'class_name' => $campus . ' ' . $program . ' ' . chr(65 + ($i % 5)) . 'クラス',
                'lesson_number' => $i % 50 + 1,
                'lesson_title' => 'Unit' . rand(1, 20) . ': ' . ['文法', '読解', 'リスニング', 'スピーキング', 'ライティング'][$i % 5] . '演習',
                'lesson_date' => $date,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'format' => $formats[$i % count($formats)],
                'campus' => $campus,
                'room_id' => 'ROOM-' . sprintf('%02d', $i % 8 + 1),
                'capacity' => rand(6, 12),
                'instructor_id' => $instructors[$i % count($instructors)],
                'status' => now()->parse($date)->isPast() ? 'completed' : 'active',
                'enrolled_count' => rand(3, 10),
                'attendance_rate' => rand(70, 100) / 100.0,
                'notify_reminder' => true,
                'state_version' => 1,
            ]);
        }
    }
}
