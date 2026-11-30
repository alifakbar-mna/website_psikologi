<?php

namespace App\Jobs;

use App\Mail\ReviewDecision;
use App\Models\Document;
use App\Models\SetupCleaningBatch;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendReviewDecision implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public function __construct(
        public string $email,
        public string $title,
        public string $status,
        public ?string $note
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

        $user = User::where('email', $this->email)->first();

        if (
            ! $user
            || ! Document::where('uploaded_by', $user->id)
                ->where('title', $this->title)
                ->exists()
        ) {
            return;
        }

        Mail::to($this->email)->send(
            new ReviewDecision(
                $this->title,
                $this->status,
                $this->note
            )
        );
    }
}