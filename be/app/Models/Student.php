<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Student extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_code',
        'legacy_id_v2',
        'last_name',
        'first_name',
        'last_name_kana',
        'first_name_kana',
        'last_name_roman',
        'first_name_roman',
        'date_of_birth',
        'gender',
        'school_grade',
        'attending_school',
        'course',
        'class_id',
        'school_branch',
        'primary_instructor_id',
        'sub_instructor_id',
        'enrollment_start_date',
        'contract_number',
        'current_level',
        'monthly_fee',
        'billing_cycle',
        'discount_note',
        'short_term_goal',
        'long_term_goal',
        'study_purpose',
        'learning_notes',
        'guardian_name',
        'guardian_relation',
        'phone_primary',
        'phone_secondary',
        'guardian_email',
        'line_contact',
        'postal_code',
        'prefecture',
        'address_line1',
        'address_line2',
        'privacy_consent_status',
        'privacy_consent_date',
        'deletion_request',
        'remarks',
        'status',
        'attendance_rate',
        'last_lesson_date',
        'state_version',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'enrollment_start_date' => 'date',
        'privacy_consent_date' => 'date',
        'last_lesson_date' => 'date',
        'deletion_request' => 'boolean',
        'study_purpose' => 'array',
        'monthly_fee' => 'integer',
        'attendance_rate' => 'float',
    ];

    public function getFullNameAttribute(): string
    {
        return $this->last_name . ' ' . $this->first_name;
    }

    public function getFullNameKanaAttribute(): string
    {
        return $this->last_name_kana . ' ' . $this->first_name_kana;
    }

    public function primaryInstructor()
    {
        return $this->belongsTo(User::class, 'primary_instructor_id');
    }

    public function courseTransitions()
    {
        return $this->hasMany(CourseTransition::class)->orderByDesc('transition_date');
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class)->orderByDesc('lesson_date');
    }

    public function testScores()
    {
        return $this->hasMany(TestScore::class)->orderByDesc('test_date');
    }

    public function auditLogs()
    {
        return $this->morphMany(AuditLog::class, 'target')->orderByDesc('created_at');
    }
}