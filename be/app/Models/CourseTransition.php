<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CourseTransition extends Model
{
    protected $fillable = [
        'student_id',
        'transition_number',
        'transition_date',
        'from_course',
        'to_course',
        'from_class',
        'to_class',
        'reason',
        'processed_by',
    ];

    protected $casts = ['transition_date' => 'date'];
}