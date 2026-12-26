<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inquiry extends Model
{
    protected $table = 't_interview';

    protected $fillable = [
        'inquiry_id', 'inquiry_datetime', 'campus', 'brand', 'inquiry_type',
        'channel', 'priority', 'status', 'student_id', 'student_name',
        'student_name_kana', 'grade', 'guardian_name', 'guardian_name_kana',
        'guardian_relation', 'guardian_phone', 'guardian_email',
        'inquiry_content', 'ai_summary', 'response_note',
        'next_action_date', 'assignee_id', 'escalation_to', 'escalation_datetime',
        'internal_memo', 'privacy_consent_confirmed',
        'idempotency_key', 'state_version',
    ];

    protected $casts = [
        'inquiry_datetime' => 'datetime',
        'next_action_date' => 'date',
        'escalation_datetime' => 'datetime',
        'privacy_consent_confirmed' => 'boolean',
    ];

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id', 'student_id');
    }

    public function mailLogs()
    {
        return $this->hasMany(MailLog::class, 'related_id')->where('related_type', 'inquiry');
    }
}