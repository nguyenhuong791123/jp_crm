<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Workflow extends Model
{
    protected $table = 'workflows';

    protected $fillable = [
        'code',
        'name',
        'module',
        'is_active',
        'state_version',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function states()
    {
        return $this->hasMany(WorkflowState::class, 'workflow_id');
    }

    public function transitions()
    {
        return $this->hasMany(WorkflowTransition::class, 'workflow_id');
    }
}
