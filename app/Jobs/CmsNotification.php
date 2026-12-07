<?php

namespace App\Jobs;

use App\Mail\SystemNotification;
use App\Models\Document;
use App\Models\DocumentRequest;
use App\Models\SetupCleaningBatch;
use App\Models\TemporaryPermission;
use App\Models\User;
use App\Support\RoleCatalog;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class CmsNotification implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public function __construct(
        public int $recipientId,
        public string $kind,
        public int $entityId
    ) {}

    public function backoff(): array
    {
        return [60, 300, 900, 3600];
    }

    public function handle(): void
    {
        if (! config('cms.notify_email', true)) {
            return;
        }

        $jobId = $this->job?->getJobId();

        if (
            $jobId
            && ctype_digit((string) $jobId)
            && SetupCleaningBatch::whereIn(
                'status',
                ['archived', 'restored']
            )
                ->whereJsonContains(
                    'items->_cancelled_review_jobs',
                    (int) $jobId
                )
                ->exists()
        ) {
            return;
        }

        app(RoleCatalog::class)->refresh();

        $user = User::find($this->recipientId);

        if (! $user) {
            return;
        }

        if (
            in_array(
                $this->kind,
                ['request_received', 'request_decision'],
                true
            )
        ) {
            $record = DocumentRequest::find($this->entityId);

            if (
                ! $record
                || ! User::whereKey($record->user_id)->exists()
            ) {
                return;
            }

            $label = [
                'baca_sistem' => 'baca seluruh dokumen',
                'baca_dokumen' => 'baca dokumen tertentu',
                'upload' => 'upload laporan',
            ][$record->request_type] ?? 'akses';

            if ($this->kind === 'request_received') {
                if (
                    $record->status !== 'pending'
                    || ! $user->permits('approve_access')
                ) {
                    return;
                }

                $heading = 'Permohonan akses baru';

                $body = $record->user->name
                    .' mengajukan izin '.$label
                    .'. Periksa permohonan pada sistem.';

                $url = route('lecturer.requests');
            } else {
                if (
                    $record->user_id !== $user->id
                    || ! in_array(
                        $record->status,
                        ['approved', 'rejected'],
                        true
                    )
                ) {
                    return;
                }

                $heading = $record->status === 'approved'
                    ? 'Permohonan disetujui'
                    : 'Permohonan ditolak';

                $body = 'Permohonan '.$label.' Anda '
                    .(
                        $record->status === 'approved'
                            ? 'disetujui.'
                            : 'ditolak.'
                    );

                if ($record->status === 'approved') {
                    $grant = $user->activePermissions()
                        ->where(
                            'document_request_id',
                            $record->id
                        )
                        ->where(
                            $record->request_type === 'upload'
                                ? 'can_upload'
                                : 'can_read',
                            true
                        )
                        ->orderByDesc('expired_at')
                        ->first();

                    if (
                        ! $grant
                        || ! $this->usable($grant, $user)
                    ) {
                        return;
                    }

                    $body .= "\nBerlaku sampai "
                        .$grant->expired_at->format('d M Y H:i:s')
                        .' ('.config('app.timezone').').';
                }

                if ($record->reject_reason) {
                    $body .= "\nCatatan: ".$record->reject_reason;
                }

                $url = route('student.requests');
            }
        } elseif ($this->kind === 'report_received') {
            $record = Document::find($this->entityId);

            if (
                ! $record
                || $record->review_status !== 'pending'
                || ! User::whereKey($record->uploaded_by)->exists()
                || ! $user->permits('review_uploads')
            ) {
                return;
            }

            $heading = 'Laporan menunggu review';

            $body = 'Laporan '.$record->title
                .' telah masuk atau dikirim ulang. '
                .'Periksa isi laporan dan tentukan keputusan pada sistem.';

            $url = route('reports.reviews');
        } elseif ($this->kind === 'grant_issued') {
            $record = TemporaryPermission::find($this->entityId);

            if (
                ! $record
                || ! $user->activePermissions()
                    ->whereKey($record->id)
                    ->exists()
            ) {
                return;
            }

            if (! $this->usable($record, $user)) {
                return;
            }

            $heading = 'Izin sementara diberikan';

            $accessTypes = array_filter([
                $record->can_read ? 'baca' : null,
                $record->can_upload ? 'upload' : null,
            ]);

            $body = 'Anda mendapat izin '
                .implode(' dan ', $accessTypes)
                .' sampai '
                .$record->expired_at->format('d M Y H:i:s')
                .' ('.config('app.timezone').').';

            $url = route('home');
        } else {
            return;
        }

        Mail::to($user->email)->send(
            new SystemNotification(
                $heading,
                $body,
                $url
            )
        );
    }

    private function usable(
        TemporaryPermission $grant,
        User $user
    ): bool {
        if (
            $grant->can_read
            && ! $user->permits('read')
        ) {
            return false;
        }

        if (
            $grant->can_upload
            && ! $user->permits('upload')
        ) {
            return false;
        }

        if (
            $grant->document_id
            && ! $grant->document?->isPublished()
        ) {
            return false;
        }

        return true;
    }
}