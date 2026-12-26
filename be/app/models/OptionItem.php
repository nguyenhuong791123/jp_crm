<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OptionItem extends Model
{
    protected $fillable = [
        'group_id', 'code', 'label', 'sort_order', 'is_active', 'is_default', 'state_version',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_active' => 'boolean',
        'is_default' => 'boolean',
    ];

    public function group()
    {
        return $this->belongsTo(OptionGroup::class, 'group_id');
    }
}