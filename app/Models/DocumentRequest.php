<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DocumentRequest extends Model
{
    use HasFactory, SoftDeletes;

    protected $with = ['accessGrants'];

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

    public function accessGrants()
    {
        return $this->hasMany(
            TemporaryPermission::class,
            'document_request_id'
        )->withTrashed();
    }

    public function accessSummary(): array
    {
        if ($this->status !== 'approved') {
            return [
                'state' => 'none',
                'label' => 'Belum ada izin',
                'until' => null,
                'reason' => null,
            ];
        }

        $grants = $this->accessGrants->filter(function ($grant) {
            if (
                $grant->user_id !== $this->user_id
                || ! $grant->expired_at
            ) {
                return false;
            }

            return match ($this->request_type) {
                'upload' => $grant->can_upload
                    && $grant->document_id === null,

                'baca_sistem' => $grant->can_read
                    && $grant->document_id === null,

                'baca_dokumen' => $grant->can_read
                    && $this->document_id !== null
                    && $grant->document_id === $this->document_id,

                default => false,
            };
        });

        if ($grants->isEmpty()) {
            return [
                'state' => 'unknown',
                'label' => 'Izin belum dapat diverifikasi',
                'until' => null,
                'reason' => null,
            ];
        }

        $stamp = now();

        $active = $grants
            ->filter(
                fn ($grant) => ! $grant->trashed()
                    && $grant->expired_at->greaterThan($stamp)
            )
            ->sortByDesc(
                fn ($grant) => $grant->expired_at->timestamp
            )
            ->first();

        if ($active) {
            return [
                'state' => 'active',
                'label' => 'Izin masih berlaku',
                'until' => $active->expired_at,
                'reason' => null,
            ];
        }

        $last = $grants
            ->sortByDesc(
                fn ($grant) => min(
                    $grant->expired_at->timestamp,
                    $grant->deleted_at?->timestamp ?? PHP_INT_MAX
                )
            )
            ->first();

        $revoked = $last->deleted_at
            && $last->deleted_at->lessThan($last->expired_at);

        return [
            'state' => $revoked ? 'revoked' : 'expired',

            'label' => $revoked
                ? 'Izin dicabut'
                : 'Izin kedaluwarsa',

            'until' => $revoked
                ? $last->deleted_at
                : $last->expired_at,

            'reason' => $revoked
                ? $last->revocation_reason
                : null,
        ];
    }

    public function syncAccessExpiry(): void
    {
        if (
            $this->status !== 'approved'
            || $this->trashed()
        ) {
            return;
        }

        $this->unsetRelation('accessGrants');

        $summary = $this->accessSummary();

        if ($summary['until']) {
            // Perubahan tanggal tidak mengirim ulang email keputusan.
            $this->forceFill([
                'expired_at' => $summary['until'],
            ])->saveQuietly();
        }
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