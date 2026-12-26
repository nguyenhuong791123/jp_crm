<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Enrollment extends Model
{
    use SoftDeletes;

    protected $table = 't_enroll';

    protected $fillable = [
        'contract_no', 'brand', 'campus', 'course', 'inquiry_channel',
        'student_last_name', 'student_first_name', 'student_last_name_kana',
        'student_first_name_kana', 'student_birthdate', 'grade', 'english_experience',
        'guardian_last_name', 'guardian_first_name', 'guardian_relation',
        'guardian_email', 'guardian_mobile', 'guardian_home_tel',
        'postal_code', 'prefecture', 'address',
        'trial_date', 'trial_instructor', 'contract_date', 'start_date', 'end_date',
        'monthly_fee', 'enrollment_fee_base', 'special_condition',
        'sibling_enrollment_no', 'enrollment_fee_discount', 'enrollment_fee_final',
        'material_fee_initial', 'staff_id', 'campus_approver_id',
        'campus_approved_at', 'hq_approver_id', 'hq_approved_at', 'approval_comment',
        'suspension_start_date', 'suspension_end_date', 'withdrawal_reason',
        'exit_confirmed_date', 'notes', 'privacy_consent_flag',
        'status', 'student_id', 'idempotency_key', 'state_version',
    ];

    protected $casts = [
        'student_birthdate' => 'date',
        'trial_date' => 'date',
        'contract_date' => 'date',
        'start_date' => 'date',
        'end_date' => 'date',
        'campus_approved_at' => 'datetime',
        'hq_approved_at' => 'datetime',
        'suspension_start_date' => 'date',
        'suspension_end_date' => 'date',
        'exit_confirmed_date' => 'date',
        'monthly_fee' => 'integer',
        'enrollment_fee_base' => 'integer',
        'enrollment_fee_discount' => 'integer',
        'enrollment_fee_final' => 'integer',
        'material_fee_initial' => 'integer',
        'privacy_consent_flag' => 'boolean',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id', 'student_id');
    }

    public function staff()
    {
        return $this->belongsTo(User::class, 'staff_id');
    }
}