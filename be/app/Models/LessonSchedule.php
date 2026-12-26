<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LessonSchedule extends Model
{
    protected $table = 't_lesson_schedule';

    protected $fillable = [
        'lesson_code',
        'program',
        'course_id',
        'class_name',
        'lesson_number',
        'lesson_title',
        'lesson_date',
        'start_time',
        'end_time',
        'recurrence',
        'recurrence_end_date',
        'format',
        'campus',
        'room_id',
        'capacity',
        'online_url',
        'meeting_id',
        'meeting_passcode',
        'notify_online_url',
        'instructor_id',
        'sub_instructor_id',
        'staff_id',
        'teaching_materials',
        'homework',
        'next_lesson_theme',
        'status',
        'cancellation_reason',
        'original_lesson_id',
        'transfer_students',
        'notify_on_create',
        'notify_reminder',
        'notification_message',
        'internal_note',
        'enrolled_count',
        'attendance_rate',
        'state_version',
    ];

    protected $casts = [
        'lesson_date' => 'date',
        'recurrence_end_date' => 'date',
        'transfer_students' => 'array',
        'notify_online_url' => 'boolean',
        'notify_on_create' => 'boolean',
        'notify_reminder' => 'boolean',
    ];
}
