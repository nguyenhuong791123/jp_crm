<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Billing extends Model
{
    use SoftDeletes;

    protected $table = 't_invoice';

    protected $fillable = [
        'invoice_no', 'billing_month', 'issued_date', 'due_date', 'school',
        'student_id', 'student_code', 'course_name', 'guardian_name',
        'guardian_tel', 'guardian_email', 'guardian_address',
        'tuition_fee', 'enrollment_fee', 'material_fee', 'seasonal_fee',
        'other_fee', 'discount_amount', 'discount_reason', 'total_amount',
        'line_items', 'payment_method', 'bank_name', 'bank_branch',
        'bank_account_type', 'bank_account_no', 'bank_account_name', 'remitter_name',
        'auto_reminder_enabled', 'reminder_email',
        'message_to_guardian', 'internal_note',
        'approver_id', 'approved_at', 'approval_comment',
        'paid_amount', 'unpaid_amount', 'status',
        'reminder_count', 'last_reminder_at',
        'idempotency_key', 'state_version',
    ];

    protected $casts = [
        'issued_date' => 'date',
        'due_date' => 'date',
        'approved_at' => 'datetime',
        'last_reminder_at' => 'datetime',
        'tuition_fee' => 'integer',
        'enrollment_fee' => 'integer',
        'material_fee' => 'integer',
        'seasonal_fee' => 'integer',
        'other_fee' => 'integer',
        'discount_amount' => 'integer',
        'total_amount' => 'integer',
        'paid_amount' => 'integer',
        'unpaid_amount' => 'integer',
        'reminder_count' => 'integer',
        'auto_reminder_enabled' => 'boolean',
        'line_items' => 'array',
    ];
}