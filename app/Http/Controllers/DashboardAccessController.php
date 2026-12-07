<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\DocumentRequest;
use App\Models\TemporaryPermission;
use App\Support\AccessGrant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DashboardAccessController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'tab' => 'nullable|in:read,upload,history',
            'search' => 'nullable|string|max:255',
            'source' => 'nullable|in:request,direct,unknown',
        ]);

        $tab = $data['tab'] ?? 'read';
        $search = trim($data['search'] ?? '');
        $source = $data['source'] ?? '';

        $query = TemporaryPermission::withTrashed()
            ->with([
                'user',
                'grantor',
                'document',
            ]);

        if ($tab === 'history') {
            $query->where(function ($q) {
                $q->whereNotNull('deleted_at')
                    ->orWhere('expired_at', '<=', now());
            });
        } else {
            $query->whereNull('deleted_at')
                ->where('expired_at', '>', now())
                ->where(
                    $tab === 'upload'
                        ? 'can_upload'
                        : 'can_read',
                    true
                );
        }

        if ($source === 'unknown') {
            $query->whereNull('source_type');
        } elseif ($source !== '') {
            $query->where('source_type', $source);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->whereHas(
                    'user',
                    function ($userQuery) use ($search) {
                        $userQuery
                            ->where(
                                'name',
                                'like',
                                '%'.$search.'%'
                            )
                            ->orWhere(
                                'email',
                                'like',
                                '%'.$search.'%'
                            );
                    }
                );

                if (ctype_digit($search)) {
                    $q->orWhere(
                        'target_angkatan',
                        (int) $search
                    );
                }

                if (
                    str_contains(
                        mb_strtolower($search),
                        'semua mahasiswa'
                    )
                ) {
                    $q->orWhere('is_all_students', true);
                }
            });
        }

        $grants = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $counts = [
            'read' => TemporaryPermission::active()
                ->where('can_read', true)
                ->count(),

            'upload' => TemporaryPermission::active()
                ->where('can_upload', true)
                ->count(),

            'history' => TemporaryPermission::withTrashed()
                ->where(function ($q) {
                    $q->whereNotNull('deleted_at')
                        ->orWhere('expired_at', '<=', now());
                })
                ->count(),
        ];

        $grants->getCollection()->transform(function ($grant) {
            $start = $grant->created_at->timestamp;
            $end = $grant->expired_at->timestamp;

            $totalSeconds = max(1, $end - $start);

            $stoppedAt = $grant->deleted_at
                ? min(
                    now()->timestamp,
                    $grant->deleted_at->timestamp
                )
                : now()->timestamp;

            $elapsedSeconds = max(
                0,
                min($end, $stoppedAt) - $start
            );

            $grant->setAttribute(
                'elapsed_percent',
                min(
                    100,
                    round(
                        $elapsedSeconds / $totalSeconds * 100
                    )
                )
            );

            $grant->setAttribute(
                'access_version',
                $this->version($grant)
            );

            return $grant;
        });

        return view('cms.dashboard-access', compact(
            'grants',
            'counts',
            'tab',
            'search',
            'source'
        ));
    }

    public function update(Request $request, $id)
    {
        $data = $request->validate([
            'expired_date' => 'required|date_format:Y-m-d',
            'version' => 'required|string|size:64',
            'reason' => 'required|string|max:1000',
        ]);

        $expires = AccessGrant::expiresOn(
            $data['expired_date'],
            'expired_date'
        );

        DB::transaction(function () use ($data, $expires, $id) {
            $grant = TemporaryPermission::lockForUpdate()
                ->findOrFail($id);

            $this->assertVersion(
                $grant,
                $data['version']
            );

            if (
                $grant->expired_at->lessThanOrEqualTo(now())
            ) {
                throw ValidationException::withMessages([
                    'access' =>
                        'Izin sudah kedaluwarsa. Berikan izin baru '
                        .'agar riwayat masa akses sebelumnya tetap jelas.',
                ]);
            }

            if ($grant->expired_at->equalTo($expires)) {
                throw ValidationException::withMessages([
                    'expired_date' =>
                        'Tanggal berakhir belum berubah.',
                ]);
            }

            $before = $grant->expired_at->format(
                'd M Y H:i:s'
            );

            $grant->expired_at = $expires;
            $grant->save();

            $this->syncRequest($grant);

            ActivityLog::record(
                'ACCESS_EXPIRY_UPDATED',
                'Izin #'.$grant->id
                    .' diubah dari '.$before
                    .' menjadi '
                    .$expires->format('d M Y H:i:s')
                    .'. Alasan: '.$data['reason'],
                $grant->document_id
            );
        }, 3);

        return redirect()
            ->route('admin.dashboard')
            ->with(
                'success',
                'Masa akses diperbarui sampai '
                    .$expires->format('d M Y H:i:s')
                    .' ('.config('app.timezone').').'
            );
    }

    public function destroy(Request $request, $id)
    {
        $data = $request->validate([
            'version' => 'required|string|size:64',
            'reason' => 'required|string|max:1000',
        ]);

        DB::transaction(function () use ($data, $id) {
            $grant = TemporaryPermission::lockForUpdate()
                ->findOrFail($id);

            $this->assertVersion(
                $grant,
                $data['version']
            );

            $grant->revocation_reason = $data['reason'];
            $grant->save();
            $grant->delete();

            $this->syncRequest($grant);

            ActivityLog::record(
                'ACCESS_REVOKED',
                'Izin #'.$grant->id
                    .' dicabut. Alasan: '.$data['reason'],
                $grant->document_id
            );
        }, 3);

        return redirect()
            ->route('admin.dashboard')
            ->with(
                'success',
                'Izin dicabut dan dipindahkan ke riwayat. '
                    .'Izin lain milik penerima tetap berlaku jika ada.'
            );
    }

    private function syncRequest(
        TemporaryPermission $grant
    ): void {
        if (! $grant->document_request_id) {
            return;
        }

        $record = DocumentRequest::lockForUpdate()
            ->find($grant->document_request_id);

        if (
            ! $record
            || $record->status !== 'approved'
            || $record->user_id !== $grant->user_id
        ) {
            return;
        }

        $latestExpiry = TemporaryPermission::where(
            'document_request_id',
            $record->id
        )
            ->where('user_id', $record->user_id)
            ->max('expired_at');

        $record->update([
            'expired_at' => $latestExpiry ?? now(),
        ]);
    }

    private function assertVersion(
        TemporaryPermission $grant,
        string $version
    ): void {
        if (
            ! hash_equals(
                $this->version($grant),
                $version
            )
        ) {
            throw ValidationException::withMessages([
                'access' =>
                    'Izin ini sudah berubah sejak halaman dibuka. '
                    .'Muat ulang dashboard sebelum mengubahnya.',
            ]);
        }
    }

    private function version(
        TemporaryPermission $grant
    ): string {
        return hash('sha256', implode('|', [
            $grant->id,
            $grant->getRawOriginal('expired_at'),
            $grant->getRawOriginal('updated_at'),
            $grant->getRawOriginal('deleted_at'),
        ]));
    }
}