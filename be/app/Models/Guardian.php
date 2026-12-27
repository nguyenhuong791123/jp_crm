<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Guardian extends Model
{
    use HasFactory;

    protected $fillable = [
        'guardian_code',
        'last_name',
        'first_name',
        'last_name_kana',
        'first_name_kana',
        'relationship',
        'language',
        'school',
        'phone_primary',
        'phone_secondary',
        'email_primary',
        'email_secondary',
        'postal_code',
        'prefecture',
        'address_line1',
        'address_line2',
        'contact_hours',
        'contact_preference',
        'line_linked',
        'consent_status',
        'consent_method',
        'consent_date',
        'consent_staff_id',
        'consent_document_location',
        'deletion_requested_at',
        'deletion_staff_id',
        'deletion_reason',
        'legal_retention_checked',
        'notes',
        'internal_memo',
        'legacy_id_suitecrm',
        'legacy_id_v2',
        'registered_by',
        'state_version',
    ];

    protected $casts = [
        'consent_date' => 'date',
        'deletion_requested_at' => 'date',
        'line_linked' => 'boolean',
        'legal_retention_checked' => 'boolean',
    ];

    public function getFullNameAttribute(): string
    {
        return $this->last_name . ' ' . $this->first_name;
    }

    public function getFullNameKanaAttribute(): string
    {
        return $this->last_name_kana . ' ' . $this->first_name_kana;
    }

    public function students()
    {
        return $this->belongsToMany(Student::class, 'guardian_students')
            ->withPivot('is_primary')
            ->withTimestamps();
    }

    public function consentStaff()
    {
        return $this->belongsTo(User::class, 'consent_staff_id');
    }

    public function auditLogs()
    {
        return $this->morphMany(AuditLog::class, 'target')->orderByDesc('created_at');
    }
}