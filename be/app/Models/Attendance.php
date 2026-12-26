<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    protected $table = 't_record';

    protected $fillable = [
        'student_id',
        'student_name',
        'lesson_date',
        'program',
        'lesson_name',
        'class_id',
        'school',
        'instructor',
        'status',
        'check_in_time',
        'check_out_time',
        'tardiness_type',
        'absence_type',
        'absence_reason',
        'absence_contact_channel',
        'absence_reported_at',
        'online_meeting_url',
        'grant_transfer_ticket',
        'transfer_ticket_expiry',
        'transfer_tickets',
        'lesson_start_time',
        'lesson_end_time',
        'lesson_format',
        'room',
        'lesson_content_ja',
        'lesson_content_en',
        'coaching_notes_ja',
        'coaching_notes_en',
        'homework_ja',
        'homework_en',
        'next_lesson_plan',
        'parent_message_ja',
        'parent_message_en',
        'send_parent_email',
        'email_send_timing',
        'email_scheduled_at',
        'parent_email',
        'email_language',
        'staff_memo',
        'follow_up_required',
        'follow_up_detail',
        'follow_up_due_date',
        'follow_up_assignee',
        'recorded_by',
        'recorded_at',
        'alert_flag',
        'alert_message',
        'idempotency_key',
        'state_version',
    ];

    protected $casts = [
        'lesson_date' => 'date',
        'grant_transfer_ticket' => 'boolean',
        'send_parent_email' => 'boolean',
        'follow_up_required' => 'boolean',
        'alert_flag' => 'boolean',
    ];
}
