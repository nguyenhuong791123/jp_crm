<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TestScore extends Model
{
    protected $fillable = [
        'student_id',
        'test_name',
        'test_date',
        'score',
        'max_score',
        'deviation_score',
        'comment',
    ];

    protected $casts = [
        'test_date' => 'date',
        'score' => 'float',
        'max_score' => 'float',
        'deviation_score' => 'float',
    ];
}