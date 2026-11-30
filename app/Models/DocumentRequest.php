<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DocumentRequest extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'document_id',
        'request_type',
        'reason',
        'status',
        'reject_reason',
        'action_by',
        'expired_at',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'document_id' => 'integer',
        'action_by' => 'integer',
        'expired_at' => 'datetime',
    ];

    public function scopeActive($query)
    {
        return $query
            ->where('status', 'approved')
            ->where(function ($permissionQuery) {
                $permissionQuery
                    ->whereNull('expired_at')
                    ->orWhere('expired_at', '>', now());
            });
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

    public function handler()
    {
        return $this->belongsTo(
            User::class,
            'action_by'
        )->withTrashed();
    }
}