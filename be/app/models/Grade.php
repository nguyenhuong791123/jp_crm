<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Grade extends Model
{
    protected $table = 't_exam_result';

    protected $fillable = [
        'result_code', 'schedule_code', 'schedule_kind', 'exam_type', 'exam_name',
        'exam_level', 'exam_unit', 'exam_mode', 'campus', 'class_name',
        'exam_month', 'start_datetime', 'end_datetime', 'venue', 'supervisor_id',
        'target_count', 'schedule_status', 'schedule_note',
        'student_id', 'exam_date', 'result_month', 'max_score', 'pass_score',
        'score', 'answer_time', 'pass_fail', 'grading_method', 'grading_status',
        'grader_id', 'second_grader_id', 'confirmed_date',
        'feedback', 'correction_reason', 'original_score', 'corrected_score',
        'corrected_pass_fail', 'correction_applicant_id', 'approver_id',
        'internal_memo', 'state_version',
    ];

    protected $casts = [
        'start_datetime' => 'datetime',
        'end_datetime' => 'datetime',
        'exam_date' => 'date',
        'confirmed_date' => 'date',
        'score' => 'integer',
        'max_score' => 'integer',
        'pass_score' => 'integer',
        'original_score' => 'integer',
        'corrected_score' => 'integer',
        'answer_time' => 'integer',
        'target_count' => 'integer',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id', 'student_id');
    }
}