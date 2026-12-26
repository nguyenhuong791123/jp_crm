<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Student extends Model
{
    use SoftDeletes;

    protected $table = 'm_client';

    protected $fillable = [
        'student_id',
        'last_name',
        'first_name',
        'last_name_kana',
        'first_name_kana',
        'gender',
        'birth_date',
        'grade',
        'status',
        'brand',
        'campus',
        'trial_date',
        'enrolled_date',
        'expected_graduation_date',
        'postal_code',
        'prefecture',
        'city',
        'address_detail',
        'student_email',
        'student_phone',
        'guardian1_name',
        'guardian1_name_kana',
        'guardian1_relation',
        'guardian1_phone',
        'guardian1_email',
        'guardian1_is_emergency',
        'guardian1_lang',
        'guardian1_contact_time',
        'guardian1_note',
        'guardian2_name',
        'guardian2_name_kana',
        'guardian2_relation',
        'guardian2_phone',
        'guardian2_email',
        'guardian2_is_emergency',
        'guardian2_lang',
        'guardian2_contact_time',
        'course',
        'lesson_schedule',
        'teacher',
        'english_level',
        'learning_goal',
        'lead_source',
        'trial_channel',
        'monthly_fee',
        'billing_guardian',
        'payment_method',
        'discount',
        'special_note_tags',
        'special_note_detail',
        'internal_memo',
        'consent_date',
        'staff',
        'legacy_id_v2',
        'legacy_id_crm',
        'last_contact',
        'state_version',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'trial_date' => 'date',
        'enrolled_date' => 'date',
        'expected_graduation_date' => 'date',
        'consent_date' => 'date',
        'last_contact' => 'date',
        'guardian1_is_emergency' => 'boolean',
        'guardian2_is_emergency' => 'boolean',
        'special_note_tags' => 'array',
    ];
}
