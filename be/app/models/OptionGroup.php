<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OptionGroup extends Model
{
    protected $fillable = [
        'code', 'name', 'description', 'is_active', 'state_version',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function items()
    {
        return $this->hasMany(OptionItem::class, 'group_id')->orderBy('sort_order');
    }

    public function activeItems()
    {
        return $this->hasMany(OptionItem::class, 'group_id')
            ->where('is_active', true)
            ->orderBy('sort_order');
    }
}