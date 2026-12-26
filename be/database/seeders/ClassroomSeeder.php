<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Classroom;

class ClassroomSeeder extends Seeder
{
    public function run(): void
    {
        $schools = [
            ['SCH-001', '渋谷校', 'シブヤコウ', '150-0043', '東京都', '渋谷区', '道玄坂1-12-1 渋谷マークシティ5F', 'JR渋谷駅ハチ公口より徒歩5分', '03-1234-5001', 'shibuya@jprep.co.jp', 8, 120, ['英語塾 J PREP', 'J PREP Kids']],
            ['SCH-002', '自由が丘校', 'ジユウガオカコウ', '152-0035', '東京都', '目黒区', '自由が丘2-10-7 自由が丘ビル3F', '東急自由が丘駅より徒歩3分', '03-1234-5002', 'jiyugaoka@jprep.co.jp', 5, 60, ['英語塾 J PREP', 'J PREP Kids', 'J PREP A+']],
            ['SCH-003', '吉祥寺校', 'キチジョウジコウ', '180-0004', '東京都', '武蔵野市', '吉祥寺本町1-15-3 吉祥寺ビル4F', 'JR吉祥寺駅北口より徒歩5分', '0422-12-5003', 'kichijoji@jprep.co.jp', 6, 80, ['英語塾 J PREP', 'J PREP Kids']],
            ['SCH-004', '横浜校', 'ヨコハマコウ', '220-0012', '神奈川県', '横浜市西区', '高島2-16-1 ルミネ横浜5F', 'JR横浜駅東口より徒歩3分', '045-123-5004', 'yokohama@jprep.co.jp', 6, 75, ['英語塾 J PREP', 'J PREP Kids', 'J PREP A+']],
            ['SCH-005', '二子玉川校', 'フタコタマガワコウ', '158-0094', '東京都', '世田谷区', '玉川3-17-1 二子玉川ライズ3F', '東急二子玉川駅より徒歩2分', '03-1234-5005', 'futakotamagawa@jprep.co.jp', 4, 50, ['英語塾 J PREP', 'J PREP Kids', 'Sunnyside International Kindergarten']],
            ['SCH-006', 'あざみ野校', 'アザミノコウ', '225-0011', '神奈川県', '横浜市青葉区', 'あざみ野1-5-1 あざみ野ビル2F', '東急あざみ野駅より徒歩4分', '045-123-5006', 'azamino@jprep.co.jp', 4, 48, ['J PREP A+', 'Sunnyside International Kindergarten']],
        ];

        foreach ($schools as [$code, $name, $kana, $postal, $pref, $city, $addr, $station, $phone, $email, $rooms, $capacity, $programs]) {
            Classroom::firstOrCreate(
                ['school_code' => $code],
                [
                    'school_name' => $name,
                    'school_name_kana' => $kana,
                    'status' => '開校中',
                    'program_types' => $programs,
                    'open_date' => '2020-04-01',
                    'postal_code' => $postal,
                    'prefecture' => $pref,
                    'city' => $city,
                    'address_detail' => $addr,
                    'nearest_station' => $station,
                    'phone' => $phone,
                    'email' => $email,
                    'room_count' => $rooms,
                    'total_capacity' => $capacity,
                    'open_days' => ['月曜日', '火曜日', '水曜日','木曜日', '金曜日', '土曜日'],
                'common_facilities' => ['Wi-Fi', '自習室', 'コンビニ近接'],
                'is_active' => true,
            ]
        ],
        [
            'code' => 'SCH-002',
            'name' => '自由が丘校',
            'name_kana' => 'ジユウガオカコウ',
            'postal_code' => '152-0035',
            'prefecture' => '東京都',
            'city' => '目黒区',
            'address' => '自由が丘2-9-6 TOKYUビル3F',
            'nearest_station' => '自由が丘駅',
            'phone' => '03-5731-2345',
            'email' => 'jiyugaoka@jprep.co.jp',
            'room_count' => 8,
            'capacity' => 120,
            'program_types' => ['中学受験', '高校受験', '大学受験'],
            'open_days' => ['火曜日', '水曜日', '木曜日', '金曜日', '土曜日', '日曜日'],
            'common_facilities' => ['Wi-Fi', '自習室', 'カフェテリア', 'コインロッカー'],
            'is_active' => true,
        ],
        [
            'code' => 'SCH-003',
            'name' => '吉祥寺校',
            'name_kana' => 'キチジョウジコウ',
            'postal_code' => '180-0004',
            'prefecture' => '東京都',
            'city' => '武蔵野市',
            'address' => '吉祥寺本町1-11-22 コピスビル4F',
            'nearest_station' => '吉祥寺駅',
            'phone' => '0422-23-3456',
            'email' => 'kichijoji@jprep.co.jp',
            'room_count' => 10,
            'capacity' => 150,
            'program_types' => ['中学受験', '高校受験', '大学受験', '英会話'],
            'open_days' => ['月曜日', '火曜日', '水曜日', '木曜日', '金曜日', '土曜日'],
            'common_facilities' => ['Wi-Fi', '自習室', '駐輪場', 'コンビニ近接'],
            'is_active' => true,
        ],
        [
            'code' => 'SCH-004',
            'name' => '横浜校',
            'name_kana' => 'ヨコハマコウ',
            'postal_code' => '220-0011',
            'prefecture' => '神奈川県',
            'city' => '横浜市西区',
            'address' => '高島2-16-1 ルミネ横浜7F',
            'nearest_station' => '横浜駅',
            'phone' => '045-441-4567',
            'email' => 'yokohama@jprep.co.jp',
            'room_count' => 12,
            'capacity' => 180,
            'program_types' => ['小学生コース', '中学受験', '高校受験', '大学受験', '英会話'],
            'open_days' => ['月曜日', '火曜日', '水曜日', '木曜日', '金曜日', '土曜日', '日曜日'],
            'common_facilities' => ['Wi-Fi', '自習室', 'カフェテリア', 'コインロッカー', 'バリアフリー'],
            'is_active' => true,
        ],
        [
            'code' => 'SCH-005',
            'name' => '二子玉川校',
            'name_kana' => 'フタコタマガワコウ',
            'postal_code' => '158-0094',
            'prefecture' => '東京都',
            'city' => '世田谷区',
            'address' => '玉川3-17-1 ライズ・ショッピングセンター4F',
            'nearest_station' => '二子玉川駅',
            'phone' => '03-5716-5678',
            'email' => 'futakotamagawa@jprep.co.jp',
            'room_count' => 9,
            'capacity' => 135,
            'program_types' => ['中学受験', '高校受験', '大学受験'],
            'open_days' => ['火曜日', '水曜日', '木曜日', '金曜日', '土曜日'],
            'common_facilities' => ['Wi-Fi', '自習室', 'コインロッカー'],
            'is_active' => true,
        ],
        [
            'code' => 'SCH-006',
            'name' => 'あざみ野校',
            'name_kana' => 'アザミノコウ',
            'postal_code' => '225-0011',
            'prefecture' => '神奈川県',
            'city' => '横浜市青葉区',
            'address' => 'あざみ野1-5-1 あざみ野センター3F',
            'nearest_station' => 'あざみ野駅',
            'phone' => '045-902-6789',
            'email' => 'azamino@jprep.co.jp',
            'room_count' => 7,
            'capacity' => 100,
            'program_types' => ['小学生コース', '中学受験', '高校受験'],
            'open_days' => ['月曜日', '水曜日', '木曜日', '金曜日', '土曜日'],
            'common_facilities' => ['Wi-Fi', '自習室', '駐輪場'],
            'is_active' => true,
        ],
    ];

    public function run(): void
    {
        foreach (self::SCHOOLS as $school) {
            Classroom::firstOrCreate(
                ['code' => $school['code']],
                $school
            );
        }
    }
}