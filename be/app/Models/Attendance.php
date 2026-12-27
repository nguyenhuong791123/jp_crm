<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    protected $fillable = [
        'student_id',
        'lesson_date',
        'lesson_name',
        'status',
        'absence_reason',
        'makeup_date',
    ];

    protected $casts = [
        'lesson_date' => 'date',
        'makeup_date' => 'date',
    ];
}