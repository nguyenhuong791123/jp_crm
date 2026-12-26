<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\OptionGroup;
use App\Models\OptionItem;

class OptionSeeder extends Seeder
{
    public function run(): void
    {
        $groups = [
            ['gender', '性別', [['男性','male'],['女性','female'],['回答しない','no_answer']]],
            ['grade', '学年', [['年少','nursery'],['年中','kindergarten_mid'],['年長','kindergarten_senior'],['小1','e1'],['小2','e2'],['小3','e3'],['小4','e4'],['小5','e5'],['小6','e6'],['中1','j1'],['中2','j2'],['中3','j3'],['高1','h1'],['高2','h2'],['高3','h3']]],
            ['brand', 'ブランド区分', [['英語塾 J PREP','jprep'],['J PREP Kids','kids'],['J PREP A+','aplus'],['Sunnyside International Kindergarten','sunnyside']]],
            ['campus', '校舎', [['渋谷校','shibuya'],['自由が丘校','jiyugaoka'],['吉祥寺校','kichijoji'],['横浜校','yokohama'],['二子玉川校','futakotamagawa'],['四谷校','yotsuya'],['あざみ野校','azamino'],['オンライン','online']]],
            ['enrollment_status', '在籍状況', [['体験申込','trial'],['体験済','trial_done'],['入塾手続き中','applying'],['受講中','active'],['休会','suspended'],['卒業','graduated'],['退会','withdrawn']]],
            ['inquiry_type', '対応区分', [['入塾・体験相談','trial_consult'],['欠席・振替連絡','absence'],['定期面談','regular_meeting'],['進路・学習相談','career'],['料金・手続き相談','fee'],['クレーム・重要連絡','claim'],['再入塾相談','reenroll']]],
            ['inquiry_channel', '受付チャネル', [['電話（CTI）','phone'],['メール','email'],['対面・来校','visit'],['Webフォーム','web'],['オンライン面談','online']]],
            ['priority', '優先度', [['通常','normal'],['高（当日中）','high'],['緊急（即対応）','urgent']]],
            ['attendance_status', '出欠ステータス', [['出席','attended'],['欠席','absent'],['遅刻','late'],['振替出席','transfer_attended'],['オンライン出席','online_attended'],['公欠','official_absence'],['振替待ち','transfer_pending']]],
            ['lesson_format', '授業形式', [['対面','in_person'],['オンライン','online'],['ハイブリッド','hybrid']]],
            ['payment_method', '支払方法', [['口座振替','bank_transfer_auto'],['クレジットカード','credit_card'],['銀行振込','bank_transfer'],['現金','cash']]],
            ['lead_source', 'リードソース', [['Webサイト問い合わせ','web'],['電話問い合わせ','phone'],['来校','visit'],['保護者紹介','parent_referral'],['在籍生徒紹介','student_referral'],['SNS広告','sns'],['チラシ・パンフレット','flyer'],['学校経由','school'],['その他','other']]],
            ['english_level', '英語レベル', [['英検5級以下','eiken_5_below'],['英検5級','eiken_5'],['英検4級','eiken_4'],['英検3級','eiken_3'],['英検準2級','eiken_pre2'],['英検2級','eiken_2'],['英検準1級','eiken_pre1'],['英検1級','eiken_1'],['未測定','unknown']]],
            ['special_note_tags', '特記事項タグ', [['アレルギー','allergy'],['健康配慮','health'],['海外大受験','overseas'],['兄弟在籍','sibling'],['特待生','scholarship'],['奨学生','scholarship2'],['要フォロー','follow_up'],['保護者対応注意','guardian_caution'],['その他','other']]],
            ['withdrawal_reason', '退会理由', [['一時的な都合（家庭事情）','family'],['海外転居・転勤','overseas'],['体調不良・療養','health'],['費用負担','cost'],['スケジュール調整','schedule'],['学習目標の達成・卒業','goal'],['他塾・学校行事との重複','other_school'],['その他（備考に記載）','other']]],
            ['absence_reason', '欠席理由', [['発熱・体調不良','fever'],['感染症（インフルエンザ等）','infection'],['家庭の都合','family'],['学校行事・遠足','school_event'],['入学試験','exam'],['冠婚葬祭','ceremony'],['交通機関遅延','transport'],['その他','other']]],
            ['exam_type', '試験種別', [['単語小テスト','vocab_quiz'],['Unitテスト','unit_test'],['レベル判定テスト','level_test'],['修了試験','final_exam']]],
            ['billing_status', '請求ステータス', [['作成中','draft'],['発行済','issued'],['一部入金','partial'],['入金完了','paid'],['期日超過','overdue']]],
            ['reenroll_status', '再入塾申請ステータス', [['申請中','applying'],['校舎長承認済み','campus_approved'],['本部承認済み','hq_approved'],['契約再開済み','restarted'],['取り下げ','withdrawn']]],
            ['employment_type', '雇用区分', [['正社員','full_time'],['契約社員','contract'],['アルバイト','part_time'],['業務委託','freelance']]],
            ['instructor_status', '講師稼働ステータス', [['試用期間中','probation'],['稼働中','active'],['一時休止','paused'],['退職済','retired']]],
            ['school_status', '校舎ステータス', [['準備中','preparing'],['開校中','open'],['休校中','closed_temp'],['閉校','closed']]],
            ['prefecture', '都道府県', [['東京都','tokyo'],['神奈川県','kanagawa'],['埼玉県','saitama'],['千葉県','chiba'],['大阪府','osaka'],['愛知県','aichi'],['福岡県','fukuoka'],['北海道','hokkaido'],['その他','other']]],
            ['guardian_relation', '続柄', [['父','father'],['母','mother'],['祖父','grandfather'],['祖母','grandmother'],['その他保護者','other']]],
            ['special_condition', '特別条件', [['なし','none'],['兄弟割引（入会金50%減額）','sibling_discount'],['入会金免除','fee_exempt'],['月謝割引','monthly_discount'],['特待生割引','scholarship_discount'],['紹介割引','referral_discount'],['その他（備考に記載）','other']]],
        ];

        foreach ($groups as [$code, $name, $items]) {
            $group = OptionGroup::firstOrCreate(
                ['code' => $code],
                ['name' => $name, 'is_active' => true, 'state_version' => 1]
            );
            foreach ($items as $i => [$label, $itemCode]) {
                OptionItem::firstOrCreate(
                    ['group_id' => $group->id, 'code' => $itemCode],
                    ['label' => $label, 'sort_order' => $i, 'is_active' => true, 'is_default' => false, 'state_version' => 1]
                );
            }
        }
    }
}