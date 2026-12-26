<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Inquiry extends Model
{
    use SoftDeletes;

    protected $table = 't_interview';

    protected $fillable = [
        'inquiry_id',
        'inquiry_datetime',
        'campus',
        'brand',
        'inquiry_type',
        'channel',
        'priority',
        'status',
        'student_id',
        'student_name',
        'student_name_kana',
        'grade',
        'guardian_name',
        'guardian_name_kana',
        'guardian_relation',
        'guardian_phone',
        'guardian_email',
        'inquiry_content',
        'ai_summary',
        'response_note',
        'next_action_date',
        'assignee',
        'escalation_to',
        'escalation_datetime',
        'internal_memo',
        'privacy_consent_confirmed',
        'state_version',
        'idempotency_key',
    ];

    protected $casts = [
        'inquiry_datetime' => 'datetime',
        'escalation_datetime' => 'datetime',
        'next_action_date' => 'date',
        'privacy_consent_confirmed' => 'boolean',
    ];
}
