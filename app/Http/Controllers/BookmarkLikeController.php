<?php

namespace App\Http\Controllers;

use App\Models\Bookmark;
use App\Models\Document;
use App\Models\Like;
use Illuminate\Support\Facades\DB;

class BookmarkLikeController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        $documents = Document::published()
            ->whereHas(
                'bookmarks',
                fn ($query) => $query->where('user_id', $user->id)
            )
            ->with(['category', 'uploader', 'likes', 'bookmarks'])
            ->latest()
            ->paginate(12);

        return view('student-bookmarks', compact('documents'));
    }

    public function toggleBookmark($id)
    {
        return $this->toggle($id, Bookmark::class);
    }

    public function toggleLike($id)
    {
        return $this->toggle($id, Like::class);
    }

    private function toggle($id, string $model)
    {
        return DB::transaction(function () use ($id, $model) {
            $user = auth()->user();
            $document = Document::lockForUpdate()->findOrFail($id);

            abort_unless(
                $document->isPublished()
                    && $user->hasAccessToDocument($id),
                403,
                'Izin baca belum aktif.'
            );

            $record = $model::withTrashed()
                ->where('user_id', $user->id)
                ->where('document_id', $id)
                ->first();

            $active = ! $record || $record->trashed();

            if (! $record) {
                $model::create([
                    'user_id' => $user->id,
                    'document_id' => $id,
                ]);
            } elseif ($active) {
                $record->restore();
                $record->update(['deleted_batch_id' => null]);
            } else {
                $record->delete();
            }

            if ($model === Bookmark::class) {
                return response()->json([
                    'success' => true,
                    'is_bookmarked' => $active,
                    'message' => $active
                        ? 'Dokumen disimpan.'
                        : 'Dokumen dikeluarkan dari Simpanan Saya.',
                ]);
            }

            return response()->json([
                'success' => true,
                'is_liked' => $active,
                'total_likes' => Like::where('document_id', $id)->count(),
            ]);
        });
    }
}