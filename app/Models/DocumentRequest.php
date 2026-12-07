<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DocumentRequest extends Model
{
    use HasFactory, SoftDeletes;

    protected $with = [
        'accessGrants',
    ];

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

    public function accessGrants()
    {
        return $this->hasMany(
            TemporaryPermission::class,
            'document_request_id'
        )->withTrashed();
    }

    public function accessSummary(): ?array
    {
        if ($this->status !== 'approved') {
            return null;
        }

        $this->loadMissing('accessGrants');

        $grants = $this->accessGrants->where(
            'user_id',
            $this->user_id
        );

        if ($grants->isEmpty()) {
            return [
                'state' => 'unknown',
                'label' => 'Izin lama belum terhubung',
                'until' => null,
                'reason' => null,
            ];
        }

        $active = $grants
            ->filter(
                fn ($grant) =>
                    ! $grant->trashed()
                    && $grant->expired_at->isFuture()
            )
            ->sortByDesc(
                fn ($grant) => $grant->expired_at->timestamp
            )
            ->first();

        if ($active) {
            return [
                'state' => 'active',
                'label' => 'Izin aktif',
                'until' => $active->expired_at,
                'reason' => null,
            ];
        }

        $expired = $grants
            ->filter(
                fn ($grant) => ! $grant->trashed()
            )
            ->sortByDesc(
                fn ($grant) => $grant->expired_at->timestamp
            )
            ->first();

        if ($expired) {
            return [
                'state' => 'expired',
                'label' => 'Izin kedaluwarsa',
                'until' => $expired->expired_at,
                'reason' => null,
            ];
        }

        $revoked = $grants
            ->sortByDesc(
                fn ($grant) =>
                    $grant->deleted_at?->timestamp ?? 0
            )
            ->first();

        return [
            'state' => 'revoked',
            'label' => 'Izin dicabut',
            'until' => $revoked->deleted_at,
            'reason' => $revoked->revocation_reason,
        ];
    }

    public function handler()
    {
        return $this->belongsTo(
            User::class,
            'action_by'
        )->withTrashed();
    }
}