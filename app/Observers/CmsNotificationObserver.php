<?php

namespace App\Observers;

use App\Jobs\CmsNotification;
use App\Models\Document;
use App\Models\DocumentRequest;
use App\Models\TemporaryPermission;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class CmsNotificationObserver
{
    private function send(
        int $userId,
        string $kind,
        int $entityId
    ): void {
        if (config('cms.notify_email', true)) {
            CmsNotification::dispatch(
                $userId,
                $kind,
                $entityId
            )
                ->onConnection('database')
                ->beforeCommit();
        }
    }

    private function reviewers(
        string $permission,
        string $kind,
        Model $record
    ): void {
        foreach (User::cursor() as $user) {
            if ($user->permits($permission)) {
                $this->send(
                    $user->id,
                    $kind,
                    $record->id
                );
            }
        }
    }

    public function created(Model $record): void
    {
        if ($record instanceof DocumentRequest) {
            $this->reviewers(
                'approve_access',
                'request_received',
                $record
            );
        } elseif (
            $record instanceof Document
            && $record->review_status === 'pending'
        ) {
            $this->reviewers(
                'review_uploads',
                'report_received',
                $record
            );
        } elseif ($record instanceof TemporaryPermission) {
            if (! $record->sendNotification) {
                return;
            }

            foreach (User::cursor() as $user) {
                $target = $record->user_id === $user->id
                    || (
                        $user->isMahasiswa()
                        && (
                            $record->is_all_students
                            || (
                                $record->target_angkatan
                                && $record->target_angkatan
                                    === $user->angkatan
                            )
                        )
                    );

                if ($target) {
                    $this->send(
                        $user->id,
                        'grant_issued',
                        $record->id
                    );
                }
            }
        }
    }

    public function updated(Model $record): void
    {
        if (
            $record instanceof DocumentRequest
            && $record->wasChanged('status')
            && in_array(
                $record->status,
                ['approved', 'rejected'],
                true
            )
        ) {
            $this->send(
                $record->user_id,
                'request_decision',
                $record->id
            );
        } elseif (
            $record instanceof Document
            && $record->wasChanged('review_status')
            && $record->review_status === 'pending'
        ) {
            $this->reviewers(
                'review_uploads',
                'report_received',
                $record
            );
        }
    }
}