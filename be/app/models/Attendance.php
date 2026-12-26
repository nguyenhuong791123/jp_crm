<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    protected $table = 't_record';

    protected $fillable = [
        'student_id', 'school', 'program', 'lesson_date', 'class_id',
        'lesson_name', 'lesson_start_time', 'lesson_end_time', 'room',
        'lesson_format', 'instructor_id', 'attendance_status',
        'check_in_time', 'check_out_time', 'tardiness_type', 'absence_type',
        'absence_reason', 'absence_contact_channel', 'absence_reported_at',
        'online_meeting_url', 'grant_transfer_ticket', 'transfer_ticket_expiry',
        'lesson_content_ja', 'lesson_content_en', 'coaching_notes_ja', 'coaching_notes_en',
        'homework_ja', 'homework_en', 'next_lesson_plan',
        'parent_message_ja', 'parent_message_en',
        'send_parent_email', 'email_send_timing', 'email_scheduled_at',
        'parent_email', 'email_language',
        'staff_memo', 'follow_up_required', 'follow_up_detail',
        'follow_up_due_date', 'follow_up_assignee_id', 'recorded_by_id',
        'consecutive_absence_count', 'state_version',
    ];

    protected $casts = [
        'lesson_date' => 'date',
        'absence_reported_at' => 'datetime',
        'transfer_ticket_expiry' => 'date',
        'email_scheduled_at' => 'datetime',
        'follow_up_due_date' => 'date',
        'send_parent_email' => 'boolean',
        'grant_transfer_ticket' => 'boolean',
        'follow_up_required' => 'boolean',
        'consecutive_absence_count' => 'integer',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id', 'student_id');
    }

    public function instructor()
    {
        return $this->belongsTo(Instructor::class, 'instructor_id');
    }
}