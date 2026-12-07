<?php

namespace App\Jobs;

use App\Mail\ReviewDecision;
use App\Models\ActivityLog;
use App\Models\Document;
use App\Models\SetupCleaningBatch;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

class SendReviewDecision implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public ?int $documentId = null;
    public ?int $recipientId = null;
    public ?int $decisionLogId = null;

    public function __construct(
        public string $email,
        public string $title,
        public string $status,
        public ?string $note,
        ?int $documentId = null,
        ?int $recipientId = null,
        ?int $decisionLogId = null
    ) {
        $this->documentId = $documentId;
        $this->recipientId = $recipientId;
        $this->decisionLogId = $decisionLogId;
    }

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

        if ($this->documentId && $this->recipientId) {
            $user = User::find($this->recipientId);
            $document = Document::find($this->documentId);
        } else {
            // Mendukung job yang sudah mengantre sebelum pembaruan.
            $user = User::where(
                'email',
                $this->email
            )->first();

            if (! $user) {
                return;
            }

            $matches = Document::withTrashed()
                ->where('uploaded_by', $user->id)
                ->where('title', $this->title)
                ->limit(2)
                ->get();

            if ($matches->count() !== 1) {
                throw new RuntimeException(
                    'Job review lama tidak dapat dipetakan '
                    .'ke satu laporan. Periksa antrean gagal; '
                    .'email belum dikirim.'
                );
            }

            $document = $matches->first();
        }

        if (
            ! $user
            || ! $document
            || $document->trashed()
            || $document->uploaded_by !== $user->id
        ) {
            return;
        }

        if ($this->decisionLogId !== null) {
            $latestDecision = ActivityLog::where(
                'document_id',
                $document->id
            )
                ->where('action', 'REVIEW_UPLOAD')
                ->max('id');

            if ((int) $latestDecision !== $this->decisionLogId) {
                return;
            }
        }

        if (
            $document->review_status === 'pending'
            || $document->reviewLabel() !== $this->status
        ) {
            return;
        }

        Mail::to($user->email)->send(
            new ReviewDecision(
                $document->title,
                $document->reviewLabel(),
                $document->review_note
            )
        );
    }
}