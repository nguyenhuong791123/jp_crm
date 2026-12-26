<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReEnroll extends Model
{
    protected $table = 't_reenroll';

    protected $fillable = [
        'app_no', 'applied_at', 'staff_id', 'student_id', 'student_name',
        'student_name_kana', 'student_dob', 'guardian_name', 'guardian_relation',
        'guardian_phone', 'guardian_email', 'brand', 'campus', 'desired_start',
        'grade', 'prev_exit_date', 'prev_exit_reason', 'prev_enrollment_months',
        'prev_course', 'prev_instructor', 'unpaid_flag', 'unpaid_amount',
        'unpaid_resolution', 'level_assessment', 'assessment_date',
        'assessment_instructor_id', 'assessed_level', 'assessment_comment',
        'fee_type', 'enrollment_fee', 'monthly_fee', 'billing_start_month',
        'fee_discount_reason', 'remarks', 'preferred_schedule',
        'campus_approver_id', 'campus_approved_at', 'campus_approval_comment',
        'hq_approver_id', 'hq_approved_at',
        'status', 'idempotency_key', 'state_version',
    ];

    protected $casts = [
        'applied_at' => 'date',
        'student_dob' => 'date',
        'desired_start' => 'date',
        'prev_exit_date' => 'date',
        'assessment_date' => 'date',
        'campus_approved_at' => 'datetime',
        'hq_approved_at' => 'datetime',
        'unpaid_amount' => 'integer',
        'enrollment_fee' => 'integer',
        'monthly_fee' => 'integer',
        'prev_enrollment_months' => 'integer',
    ];
}