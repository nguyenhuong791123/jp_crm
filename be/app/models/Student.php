<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Student extends Model
{
    use SoftDeletes;

    protected $table = 'm_client';

    protected $fillable = [
        'student_id', 'last_name', 'first_name', 'last_name_kana', 'first_name_kana',
        'gender', 'birth_date', 'grade', 'status', 'brand', 'campus',
        'postal_code', 'prefecture', 'city', 'address_detail',
        'student_email', 'student_phone',
        'guardian1_name', 'guardian1_name_kana', 'guardian1_relation',
        'guardian1_phone', 'guardian1_email', 'guardian1_is_emergency',
        'guardian1_lang', 'guardian1_contact_time', 'guardian1_note',
        'guardian2_name', 'guardian2_name_kana', 'guardian2_relation',
        'guardian2_phone', 'guardian2_email', 'guardian2_is_emergency',
        'guardian2_lang', 'guardian2_contact_time',
        'course', 'lesson_schedule', 'teacher', 'english_level',
        'learning_goal', 'lead_source', 'trial_channel',
        'monthly_fee', 'billing_guardian', 'payment_method', 'discount',
        'trial_date', 'enrolled_date', 'expected_graduation_date',
        'special_note_tags', 'special_note_detail', 'internal_memo',
        'consent_date', 'staff_id', 'legacy_id_v2', 'legacy_id_crm',
        'state_version',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'trial_date' => 'date',
        'enrolled_date' => 'date',
        'expected_graduation_date' => 'date',
        'consent_date' => 'date',
        'guardian1_is_emergency' => 'boolean',
        'guardian2_is_emergency' => 'boolean',
        'special_note_tags' => 'array',
        'monthly_fee' => 'integer',
    ];

    public function staff()
    {
        return $this->belongsTo(User::class, 'staff_id');
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class, 'student_id', 'student_id');
    }

    public function inquiries()
    {
        return $this->hasMany(Inquiry::class, 'student_id', 'student_id');
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class, 'student_id', 'student_id');
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class, 'student_id', 'student_id');
    }
}