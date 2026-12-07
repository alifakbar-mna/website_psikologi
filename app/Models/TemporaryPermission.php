<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TemporaryPermission extends Model
{
    use SoftDeletes;

    public bool $sendNotification = true;

    protected $fillable = [
        'user_id',
        'target_angkatan',
        'is_all_students',
        'document_id',
        'can_read',
        'can_upload',
        'expired_at',
        'granted_by',
        'source_type',
        'document_request_id',
        'revocation_reason',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'document_id' => 'integer',
        'granted_by' => 'integer',
        'document_request_id' => 'integer',
        'target_angkatan' => 'integer',
        'is_all_students' => 'boolean',
        'can_read' => 'boolean',
        'can_upload' => 'boolean',
        'expired_at' => 'datetime',
    ];

    public function scopeActive($query)
    {
        return $query->where('expired_at', '>', now());
    }

    public function user()
    {
        return $this->belongsTo(
            User::class,
            'user_id'
        )->withTrashed();
    }

    public function document()
    {
        return $this->belongsTo(Document::class);
    }

    public function grantor()
    {
        return $this->belongsTo(
            User::class,
            'granted_by'
        )->withTrashed();
    }

    public function accessRequest()
    {
        return $this->belongsTo(
            DocumentRequest::class,
            'document_request_id'
        )->withTrashed();
    }
}