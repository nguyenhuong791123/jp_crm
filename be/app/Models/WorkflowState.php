<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkflowState extends Model
{
    protected $table = 'workflow_states';

    protected $fillable = [
        'workflow_id',
        'code',
        'label',
        'tone',
        'kind',
        'sort_order',
    ];
}
