<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MailLog extends Model
{
    protected $table = 'mail_logs';

    public $timestamps = false;

    protected $fillable = [
        'from_address',
        'to_addresses',
        'cc_addresses',
        'subject',
        'body',
        'status',
        'error',
        'sent_by',
        'related_type',
        'related_id',
        'created_at',
    ];

    protected $casts = [
        'to_addresses' => 'array',
        'cc_addresses' => 'array',
        'created_at' => 'datetime',
    ];
}
