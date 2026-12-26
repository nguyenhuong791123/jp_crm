<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OptionGroup extends Model
{
    protected $table = 'option_groups';

    protected $fillable = [
        'code',
        'name',
        'description',
        'is_active',
        'state_version',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function items()
    {
        return $this->hasMany(OptionItem::class, 'group_id');
    }
}
