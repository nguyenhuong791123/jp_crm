<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Instructor extends Model
{
    use SoftDeletes;

    protected $table = 'm_instructor';

    protected $fillable = [
        'instructor_code',
        'name_kanji',
        'name_kana',
        'gender',
        'birth_date',
        'nationality',
        'native_language',
        'education',
        'qualifications',
        'employment_type',
        'joined_date',
        'probation_end_date',
        'contract_start_date',
        'contract_end_date',
        'hourly_rate',
        'max_monthly_lessons',
        'commute_allowance',
        'commute_allowance_limit',
        'bank_account',
        'tax_category',
        'residence_status',
        'residence_expiry',
        'email',
        'mobile_phone',
        'postal_code',
        'address',
        'emergency_contact_name',
        'emergency_contact_phone',
        'assigned_schools',
        'primary_school',
        'subjects',
        'target_grades',
        'specialties',
        'other_languages',
        'status',
        'available_days',
        'available_time_start',
        'available_time_end',
        'shift_status_current',
        'shift_notes',
        'recent_notes',
        'responsible_manager',
        'privacy_consent',
        'active_classes',
        'monthly_lessons',
        'avg_rating',
        'state_version',
    ];

    protected $casts = [
        'assigned_schools' => 'array',
        'subjects' => 'array',
        'target_grades' => 'array',
        'available_days' => 'array',
        'commute_allowance' => 'boolean',
        'privacy_consent' => 'boolean',
        'birth_date' => 'date',
        'joined_date' => 'date',
        'probation_end_date' => 'date',
        'contract_start_date' => 'date',
        'contract_end_date' => 'date',
        'residence_expiry' => 'date',
    ];
}
