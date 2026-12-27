<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkflowTransition extends Model
{
    protected $table = 'workflow_transitions';

    protected $fillable = [
        'workflow_id',
        'from_state',
        'to_state',
        'action',
        'actor_role',
        'condition_rule',
    ];
}
