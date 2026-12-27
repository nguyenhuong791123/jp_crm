<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BusinessFlow extends Model
{
    protected $fillable = ['code', 'name', 'description', 'lanes', 'steps', 'is_active', 'state_version'];

    protected $casts = [
        'lanes' => 'array',
        'steps' => 'array',
        'is_active' => 'boolean',
    ];
}