<?php

namespace App\Services;

use App\Jobs\CmsNotification;
use App\Jobs\SendReviewDecision;
use App\Models\ActivityLog;
use App\Models\SetupCleaningBatch;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SetupCleaning
{
    public const LABELS = [
        'documents' => 'Laporan (PDF tetap disimpan)',
        'document_requests' => 'Permohonan akses',
        'temporary_permissions' => 'Izin sementara',
        'bookmarks' => 'Simpanan',
        'likes' => 'Like',
        'activity_logs' => 'Log aktivitas',
        'account_requests' => 'Permohonan akun',
        'users' => 'Anggota selain admin',
        'categories' => 'Kategori',
        'user_permissions' => 'Pengecualian akun terkait',
    ];

    public function plan(array $groups, User $actor): array
    {
        $items = [];

        foreach (self::LABELS as $table => $label) {
            $query = DB::table($table)->whereNull('deleted_at');

            if ($table === 'users') {
                $query->whereNotIn(
                    'role',
                    ['admin', 'setup_admin', 'setup_disabled']
                )->where('id', '!=', $actor->id);
            }

            $items[$table] = in_array($table, $groups, true)
                ? $query->orderBy('id')->pluck('id')->all()
                : [];
        }

        $items['documents'] = $this->merge(
            $items['documents'],
            DB::table('documents')
                ->whereNull('deleted_at')
                ->whereIn('category_id', $items['categories'])
                ->pluck('id')
                ->all()
        );

        foreach ([
            'document_requests',
            'temporary_permissions',
            'bookmarks',
            'likes',
        ] as $table) {
            $related = DB::table($table)
                ->whereNull('deleted_at')
                ->where(function ($query) use ($items) {
                    $query->whereIn(
                        'document_id',
                        $items['documents']
                    )->orWhereIn(
                        'user_id',
                        $items['users']
                    );
                })
                ->pluck('id')
                ->all();

            $items[$table] = $this->merge(
                $items[$table],
                $related
            );
        }

        $items['user_permissions'] = DB::table('user_permissions')
            ->whereNull('deleted_at')
            ->whereIn('user_id', $items['users'])
            ->pluck('id')
            ->all();

        return $items;
    }

    public function archive(
        SetupCleaningBatch $batch,
        User $actor
    ): void {
        abort_unless(
            $batch->status === 'preview'
                && $batch->user_id === $actor->id,
            409,
            'Pratinjau tidak tersedia atau sudah diproses.'
        );

        abort_if(
            now()->greaterThan($batch->expires_at),
            422,
            'Pratinjau kedaluwarsa. Buat pratinjau baru.'
        );

        $items = $batch->items;

        $hasNewDocuments = DB::table('documents')
            ->whereNull('deleted_at')
            ->whereIn('category_id', $items['categories'])
            ->whereNotIn('id', $items['documents'])
            ->exists();

        if ($hasNewDocuments) {
            throw ValidationException::withMessages([
                'groups' =>
                    'Ada laporan baru dalam kategori tersebut. '
                    .'Buat pratinjau baru.',
            ]);
        }

        $items['_cancelled_review_jobs'] =
            $this->pendingReviewJobs($items);

        $counts = [];
        $stamp = now();

        foreach (self::LABELS as $table => $label) {
            $query = DB::table($table)
                ->whereIn('id', $items[$table])
                ->whereNull('deleted_at');

            if ($table === 'users') {
                $query->whereNotIn(
                    'role',
                    ['admin', 'setup_admin', 'setup_disabled']
                )->where('id', '!=', $actor->id);
            }

            $counts[$table] = $query->update([
                'deleted_at' => $stamp,
                'deleted_batch_id' => $batch->id,
            ]);
        }

        $batch->update([
            'status' => 'archived',
            'counts' => $counts,
            'items' => $items,
        ]);

        ActivityLog::record(
            'SETUP_ARCHIVE',
            'Cleaning arsip batch '.$batch->id
        );
    }

    public function restore(SetupCleaningBatch $batch): void
    {
        abort_unless(
            $batch->status === 'archived',
            409,
            'Batch ini tidak sedang diarsipkan.'
        );

        $relations = [
            'documents' => [
                'category_id' => 'categories',
            ],

            'document_requests' => [
                'user_id' => 'users',
                'document_id' => 'documents',
            ],

            'temporary_permissions' => [
                'user_id' => 'users',
                'document_id' => 'documents',
            ],

            'bookmarks' => [
                'user_id' => 'users',
                'document_id' => 'documents',
            ],

            'likes' => [
                'user_id' => 'users',
                'document_id' => 'documents',
            ],
        ];

        foreach ($relations as $table => $parents) {
            foreach ($parents as $column => $parent) {
                $parentIds = DB::table($table)
                    ->where('deleted_batch_id', $batch->id)
                    ->whereNotNull('deleted_at')
                    ->pluck($column);

                $blocked = DB::table($parent)
                    ->whereIn('id', $parentIds)
                    ->whereNotNull('deleted_at')
                    ->where(function ($query) use ($batch) {
                        $query->whereNull('deleted_batch_id')
                            ->orWhere(
                                'deleted_batch_id',
                                '!=',
                                $batch->id
                            );
                    })
                    ->exists();

                if ($blocked) {
                    throw ValidationException::withMessages([
                        'restore' =>
                            'Data induk masih diarsipkan oleh tindakan lain. '
                            .'Pulihkan data induk terlebih dahulu.',
                    ]);
                }
            }
        }

        foreach (array_keys(self::LABELS) as $table) {
            DB::table($table)
                ->where('deleted_batch_id', $batch->id)
                ->whereNotNull('deleted_at')
                ->update([
                    'deleted_at' => null,
                    'deleted_batch_id' => null,
                ]);
        }

        $batch->update([
            'status' => 'restored',
            'restored_at' => now(),
        ]);

        ActivityLog::record(
            'SETUP_RESTORE',
            'Pemulihan arsip batch '.$batch->id
        );
    }

    private function pendingReviewJobs(array $items): array
    {
        $emails = DB::table('users')
            ->whereIn('id', $items['users'])
            ->pluck('email')
            ->all();

        $reports = DB::table('documents')
            ->join(
                'users',
                'users.id',
                '=',
                'documents.uploaded_by'
            )
            ->whereIn('documents.id', $items['documents'])
            ->get([
                'documents.title',
                'users.email',
            ]);

        $jobs = DB::table('jobs')
            ->where(function ($query) {
                $query->where(
                    'payload',
                    'like',
                    '%SendReviewDecision%'
                )->orWhere(
                    'payload',
                    'like',
                    '%CmsNotification%'
                );
            })
            ->get(['id', 'payload']);

        $ids = [];

        foreach ($jobs as $job) {
            $payload = json_decode($job->payload, true);
            $serialized = $payload['data']['command'] ?? null;

            if (! is_string($serialized)) {
                continue;
            }

            try {
                $command = @unserialize(
                    $serialized,
                    [
                        'allowed_classes' => [
                            SendReviewDecision::class,
                            CmsNotification::class,
                        ],
                    ]
                );
            } catch (\Throwable) {
                continue;
            }

            if ($command instanceof CmsNotification) {
                $table = match ($command->kind) {
                    'request_received',
                    'request_decision' => 'document_requests',

                    'report_received' => 'documents',
                    'grant_issued' => 'temporary_permissions',

                    default => null,
                };

                $relatedRecipient = in_array(
                    $command->recipientId,
                    $items['users']
                );

                $relatedEntity = $table
                    && in_array(
                        $command->entityId,
                        $items[$table]
                    );

                if ($relatedRecipient || $relatedEntity) {
                    $ids[] = (int) $job->id;
                }

                continue;
            }

            if (! $command instanceof SendReviewDecision) {
                continue;
            }

            $relatedReport = $reports->contains(
                fn ($report) =>
                    $report->email === $command->email
                    && $report->title === $command->title
            );

            if (
                in_array($command->email, $emails, true)
                || $relatedReport
            ) {
                $ids[] = (int) $job->id;
            }
        }

        return $ids;
    }

    private function merge(array $left, array $right): array
    {
        return array_values(
            array_unique(
                array_merge($left, $right)
            )
        );
    }
}