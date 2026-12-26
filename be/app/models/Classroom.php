<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Classroom extends Model
{
    protected $table = 'm_classroom';

    protected $fillable = [
        'school_code', 'school_name', 'school_name_kana', 'status',
        'program_types', 'open_date', 'close_date',
        'postal_code', 'prefecture', 'city', 'address_detail',
        'nearest_station', 'map_url', 'phone', 'fax', 'email',
        'total_area', 'floor_count', 'barrier_free', 'bicycle_parking',
        'car_parking', 'common_facilities', 'room_count', 'total_capacity',
        'open_days', 'open_time_weekday', 'close_time_weekday',
        'open_time_saturday', 'close_time_saturday', 'regular_holidays',
        'manager_id', 'sub_manager_id', 'hq_contact_id',
        'legacy_id_suitecrm', 'legacy_id_v2', 'notes',
        'current_enrollment', 'utilization_rate', 'state_version',
    ];

    protected $casts = [
        'open_date' => 'date',
        'close_date' => 'date',
        'barrier_free' => 'boolean',
        'program_types' => 'array',
        'common_facilities' => 'array',
        'open_days' => 'array',
        'room_count' => 'integer',
        'total_capacity' => 'integer',
        'current_enrollment' => 'integer',
        'utilization_rate' => 'float',
        'total_area' => 'float',
        'floor_count' => 'integer',
    ];

    public function manager()
    {
        return $this->belongsTo(User::class, 'manager_id');
    }
}