<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Document;
use App\Models\TemporaryPermission;
use App\Models\User;
use App\Support\AccessGrant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AccessPermissionController extends Controller
{
    public function create()
    {
        $documents = Document::published()
            ->orderBy('title')
            ->get();

        return view(
            'admin-grant-access',
            compact('documents')
        );
    }

    public function store(Request $request)
    {
        $request->merge([
            'user_email' => strtolower(
                trim(
                    (string) $request->input('user_email', '')
                )
            ),
        ]);

        $data = $request->validate([
            'target_type' => 'required|in:single,angkatan,all',

            'duration_type' => 'required|in:default,custom',

            'user_email' =>
                'exclude_unless:target_type,single'
                .'|required|email|max:255',

            'target_angkatan' =>
                'exclude_unless:target_type,angkatan'
                .'|required|integer|between:1901,'.date('Y'),

            'expired_at' =>
                'exclude_unless:duration_type,custom'
                .'|required|date_format:Y-m-d',

            'document_id' => [
                'nullable',
                'integer',
                Rule::exists('documents', 'id')
                    ->whereNull('deleted_at'),
            ],

            'can_read' => 'nullable|boolean',
            'can_upload' => 'nullable|boolean',
        ]);

        $read = $request->boolean('can_read');
        $upload = $request->boolean('can_upload');
        $documentId = $data['document_id'] ?? null;

        if (! $read && ! $upload) {
            throw ValidationException::withMessages([
                'can_read' => 'Pilih minimal satu izin.',
            ]);
        }

        if ($upload && $documentId) {
            throw ValidationException::withMessages([
                'document_id' =>
                    'Izin upload berlaku global. '
                    .'Pilih Semua Dokumen.',
            ]);
        }

        if (
            $documentId
            && ! Document::findOrFail($documentId)->isPublished()
        ) {
            throw ValidationException::withMessages([
                'document_id' =>
                    'Dokumen tidak tersedia untuk dibaca.',
            ]);
        }

        $date = $data['duration_type'] === 'custom'
            ? $data['expired_at']
            : now()->addDays(3)->format('Y-m-d');

        $expires = AccessGrant::expiresOn(
            $date,
            'expired_at'
        );

        DB::transaction(function () use (
            $data,
            $read,
            $upload,
            $documentId,
            $expires,
            $request
        ) {
            $query = User::query();

            if ($data['target_type'] === 'single') {
                $query->where(
                    'email',
                    $data['user_email']
                );
            } else {
                $query->where('role', 'mahasiswa');

                if ($data['target_type'] === 'angkatan') {
                    $query->where(
                        'angkatan',
                        $data['target_angkatan']
                    );
                }
            }

            $recipients = $query
                ->lockForUpdate()
                ->get();

            if ($recipients->isEmpty()) {
                throw ValidationException::withMessages([
                    'access' =>
                        'Tidak ada akun aktif yang sesuai '
                        .'dengan penerima tersebut.',
                ]);
            }

            foreach ($recipients as $recipient) {
                AccessGrant::assertRecipient(
                    $recipient,
                    $read,
                    $upload
                );
            }

            $grant = TemporaryPermission::create([
                'user_id' =>
                    $data['target_type'] === 'single'
                        ? $recipients->first()->id
                        : null,

                'target_angkatan' =>
                    $data['target_type'] === 'angkatan'
                        ? $data['target_angkatan']
                        : null,

                'is_all_students' =>
                    $data['target_type'] === 'all',

                'document_id' => $documentId,
                'can_read' => $read,
                'can_upload' => $upload,
                'expired_at' => $expires,
                'granted_by' => $request->user()->id,

                'source_type' => 'direct',
                'document_request_id' => null,
            ]);

            ActivityLog::record(
                'GRANT_ACCESS',
                'Izin #'.$grant->id
                    .' untuk '.$data['target_type']
                    .' diberikan sampai '
                    .$expires->format('d M Y H:i:s'),
                $documentId
            );
        }, 3);

        return back()->with(
            'success',
            'Izin diberikan sampai '
                .$expires->format('d M Y H:i:s')
                .' ('.config('app.timezone').').'
        );
    }
}