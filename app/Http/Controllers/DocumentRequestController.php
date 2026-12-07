<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Document;
use App\Models\DocumentRequest;
use App\Models\TemporaryPermission;
use App\Models\User;
use App\Support\AccessGrant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DocumentRequestController extends Controller
{
    public function studentIndex()
    {
        return view('student-requests', [
            'requests' => DocumentRequest::with('document')
                ->where('user_id', auth()->id())
                ->latest()
                ->get(),

            'documents' => Document::published()
                ->orderBy('title')
                ->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'request_type' =>
                'required|in:baca_sistem,baca_dokumen,upload',

            'reason' => 'required|string|max:500',

            'document_id' => [
                'exclude_unless:request_type,baca_dokumen',
                'required',
                'integer',
                Rule::exists('documents', 'id')
                    ->whereNull('deleted_at'),
            ],
        ]);

        $read = $data['request_type'] !== 'upload';

        AccessGrant::assertRecipient(
            $request->user(),
            $read,
            ! $read
        );

        if ($data['request_type'] === 'baca_dokumen') {
            $document = Document::findOrFail(
                $data['document_id']
            );

            if (! $document->isPublished()) {
                throw ValidationException::withMessages([
                    'document_id' => 'Dokumen tidak tersedia.',
                ]);
            }
        } else {
            $data['document_id'] = null;
        }

        DB::transaction(
            fn () => DocumentRequest::create($data + [
                'user_id' => $request->user()->id,
                'status' => 'pending',
            ])
        );

        return back()->with(
            'success',
            'Permohonan dikirim. Menunggu persetujuan.'
        );
    }

    public function lecturerIndex()
    {
        return view('lecturer-requests', [
            'pendingRequests' => DocumentRequest::with([
                'user',
                'document',
            ])
                ->where('status', 'pending')
                ->latest()
                ->get(),
        ]);
    }

    public function process(Request $request, $id)
    {
        $data = $request->validate([
            'status' => 'required|in:approved,rejected',

            'reject_reason' =>
                'exclude_unless:status,rejected'
                .'|required|string|max:1000',

            'expired_date' =>
                'exclude_unless:status,approved'
                .'|required|date_format:Y-m-d',
        ]);

        $expires = $data['status'] === 'approved'
            ? AccessGrant::expiresOn($data['expired_date'])
            : null;

        DB::transaction(function () use (
            $request,
            $id,
            $data,
            $expires
        ) {
            $record = DocumentRequest::lockForUpdate()
                ->findOrFail($id);

            abort_unless(
                $record->status === 'pending',
                409,
                'Permohonan sudah diproses.'
            );

            abort_unless(
                in_array(
                    $record->request_type,
                    ['baca_sistem', 'baca_dokumen', 'upload'],
                    true
                ),
                422,
                'Jenis permohonan tidak didukung.'
            );

            $read = $record->request_type !== 'upload';

            if ($data['status'] === 'approved') {
                $recipient = User::lockForUpdate()
                    ->find($record->user_id);

                if (! $recipient) {
                    throw ValidationException::withMessages([
                        'access' =>
                            'Akun pemohon tidak aktif '
                            .'atau telah diarsipkan.',
                    ]);
                }

                AccessGrant::assertRecipient(
                    $recipient,
                    $read,
                    ! $read
                );

                if (
                    $record->request_type === 'baca_dokumen'
                    && (
                        ! $record->document_id
                        || ! $record->document?->isPublished()
                    )
                ) {
                    throw ValidationException::withMessages([
                        'document_id' =>
                            'Dokumen sudah tidak tersedia.',
                    ]);
                }

                $grant = new TemporaryPermission([
                    'user_id' => $recipient->id,

                    'document_id' =>
                        $record->request_type === 'baca_dokumen'
                            ? $record->document_id
                            : null,

                    'can_read' => $read,
                    'can_upload' => ! $read,
                    'expired_at' => $expires,
                    'granted_by' => $request->user()->id,
                    'source_type' => 'request',
                    'document_request_id' => $record->id,
                ]);

                $grant->sendNotification = false;
                $grant->save();

                if ($record->request_type === 'baca_dokumen') {
                    $stamp = now();

                    DB::table('bookmarks')->upsert(
                        [[
                            'user_id' => $recipient->id,
                            'document_id' => $record->document_id,
                            'created_at' => $stamp,
                            'updated_at' => $stamp,
                            'deleted_at' => null,
                            'deleted_batch_id' => null,
                        ]],
                        ['user_id', 'document_id'],
                        [
                            'updated_at',
                            'deleted_at',
                            'deleted_batch_id',
                        ]
                    );
                }
            }

            $record->update([
                'status' => $data['status'],

                'reject_reason' =>
                    $data['status'] === 'rejected'
                        ? $data['reject_reason']
                        : null,

                'expired_at' => $expires,
                'action_by' => $request->user()->id,
            ]);

            ActivityLog::record(
                'PROCESS_ACCESS',
                'Permohonan #'.$record->id
                    .' '.$data['status'],
                $record->document_id
            );
        }, 3);

        return back()->with(
            'success',
            $expires
                ? 'Permohonan disetujui sampai '
                    .$expires->format('d M Y H:i:s')
                    .' ('.config('app.timezone').').'
                : 'Permohonan ditolak.'
        );
    }
}