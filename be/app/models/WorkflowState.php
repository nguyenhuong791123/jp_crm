<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkflowState extends Model
{
    protected $fillable = [
        'workflow_id', 'code', 'label', 'tone', 'kind', 'sort_order',
    ];

    protected $casts = [
        'sort_order' => 'integer',
    ];

    public function workflow()
    {
        return $this->belongsTo(Workflow::class);
    }
}