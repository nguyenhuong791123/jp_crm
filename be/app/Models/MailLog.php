<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MailLog extends Model
{
    protected $fillable = [
        'from_address', 'to_addresses', 'cc_addresses',
        'subject', 'body', 'status', 'error',
        'sent_by', 'related_type', 'related_id',
    ];

    protected $casts = [
        'to_addresses' => 'array',
        'cc_addresses' => 'array',
    ];
}