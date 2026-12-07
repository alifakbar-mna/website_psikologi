<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Document;
use App\Models\User;
use App\Services\WatermarkedPdf;
use App\Support\RoleCatalog;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class DocumentController extends Controller
{
    public static function rules(bool $fileRequired = true): array
    {
        return [
            'title' => 'required|string|max:255',

            'category_id' => [
                'required',
                Rule::exists('categories', 'id')
                    ->where('is_hidden', false)
                    ->whereNull('deleted_at'),
            ],

            'tahun' =>
                'required|integer|between:1901,'.date('Y'),

            'dosen_pembimbing' =>
                'required|string|max:255',

            'angkatan_pembuat' =>
                'nullable|integer|between:1901,'.date('Y'),

            'case_type' =>
                'required|in:Individu,Kelompok',

            'description' =>
                'nullable|string|max:16000',

            'pdf_file' => [
                $fileRequired ? 'required' : 'nullable',
                'file',
                'mimes:pdf',
                'mimetypes:application/pdf',
                'max:10240',

                function ($attribute, $value, $fail) {
                    if (
                        $value instanceof UploadedFile
                        && file_get_contents(
                            $value->getRealPath(),
                            false,
                            null,
                            0,
                            5
                        ) !== '%PDF-'
                    ) {
                        $fail('File harus berupa PDF yang valid.');
                    }
                },
            ],
        ];
    }

    public function create()
    {
        if (! auth()->user()->hasUploadPermission()) {
            return redirect()
                ->route('home')
                ->with(
                    'error',
                    'Anda tidak memiliki izin upload aktif. '
                    .'Ajukan izin melalui Permohonan Akses.'
                );
        }

        $categories = Category::where(
            'is_hidden',
            false
        )->get();

        return view(
            'lecturer-upload',
            compact('categories')
        );
    }

    public function storeUpload(Request $request)
    {
        if (! $request->user()->hasUploadPermission()) {
            return redirect()
                ->route('home')
                ->with(
                    'error',
                    'Izin upload tidak aktif atau telah berakhir. '
                    .'Tidak ada laporan yang disimpan.'
                );
        }

        $rules = [
            'reports' => 'required|array|min:1|max:10',
        ];

        foreach (self::rules() as $field => $fieldRules) {
            $rules['reports.*.'.$field] = $fieldRules;
        }

        $data = $request->validate($rules);
        $storedPaths = [];

        try {
            DB::transaction(function () use (
                $data,
                $request,
                &$storedPaths
            ) {
                foreach ($data['reports'] as $index => $report) {
                    $path = $request
                        ->file("reports.$index.pdf_file")
                        ->store('reports', 'local');

                    if (! $path) {
                        throw new \RuntimeException(
                            'File gagal disimpan.'
                        );
                    }

                    $storedPaths[] = $path;

                    unset($report['pdf_file']);

                    $directUpload = $request
                        ->user()
                        ->permits('upload_direct');

                    $document = Document::create(
                        $report + [
                            'pdf_path' => $path,
                            'uploaded_by' => $request->user()->id,
                            'status' => 'open',
                            'review_status' => $directUpload
                                ? 'approved'
                                : 'pending',
                        ]
                    );

                    ActivityLog::record(
                        'UPLOAD',
                        'Laporan diunggah',
                        $document->id
                    );
                }
            });
        } catch (\Throwable $exception) {
            foreach ($storedPaths as $path) {
                Storage::disk('local')->delete($path);
            }

            report($exception);

            return back()
                ->withInput()
                ->withErrors([
                    'reports' =>
                        'Upload gagal; tidak ada laporan dalam batch '
                        .'ini yang disimpan. Silakan pilih file '
                        .'dan coba lagi.',
                ]);
        }

        return redirect()
            ->route('reports.mine')
            ->with(
                'success',
                count($data['reports'])
                    .' laporan berhasil diunggah.'
            );
    }

    public function index(Request $request)
    {
        $query = Document::published()->with([
            'category',
            'uploader',
            'likes',
        ]);

        $filters = [
            'search' => 'title',
            'tahun' => 'tahun',
            'dosen' => 'dosen_pembimbing',
            'angkatan' => 'angkatan_pembuat',
        ];

        foreach ($filters as $input => $column) {
            if ($request->filled($input)) {
                $query->where(
                    $column,
                    'like',
                    '%'.trim($request->string($input)).'%'
                );
            }
        }

        if ($request->filled('category_id')) {
            $query->where(
                'category_id',
                $request->category_id
            );
        }

        if (
            in_array(
                $request->case_type,
                ['Individu', 'Kelompok'],
                true
            )
        ) {
            $query->where(
                'case_type',
                $request->case_type
            );
        }

        $documents = $query
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $categories = Category::where(
            'is_hidden',
            false
        )->get();

        if ($request->ajax()) {
            return view(
                'cms.catalog-results',
                compact('documents')
            );
        }

        return view(
            'student-catalog',
            compact('documents', 'categories')
        );
    }

    public function show($id)
    {
        $document = Document::with([
            'category',
            'uploader',
            'likes',
            'bookmarks',
        ])->findOrFail($id);

        abort_unless(
            $document->isPublished()
                && auth()->user()->hasAccessToDocument(
                    $document->id
                ),
            403,
            'Laporan tidak tersedia atau izin baca tidak aktif.'
        );

        ActivityLog::record(
            'READ_DOCUMENT',
            'Membuka reader laporan',
            $document->id
        );

        return view(
            'student-document-detail',
            compact('document')
        );
    }

    public function stream(
        Request $request,
        string $filename,
        WatermarkedPdf $watermark
    ) {
        abort_unless(
            basename($filename) === $filename,
            404
        );

        $document = Document::where(
            'pdf_path',
            'reports/'.$filename
        )->firstOrFail();

        abort_unless(
            $this->canStream(
                $document,
                $request->user()
            ),
            403
        );

        if ($request->isMethod('HEAD')) {
            return response('', 200, [
                'Content-Type' => 'application/pdf',
                'Cache-Control' => 'private, no-store',
                'Accept-Ranges' => 'none',
            ]);
        }

        $output = null;

        try {
            $output = $watermark->make(
                $document,
                $request->user()
            );

            // Periksa kembali jika izin atau laporan berubah
            // selama proses pembuatan watermark.
            app(RoleCatalog::class)->refresh();

            $freshUser = User::find(
                $request->user()->id
            );

            $freshDocument = Document::find(
                $document->id
            );

            abort_unless(
                $freshUser
                    && $freshDocument
                    && $this->canStream(
                        $freshDocument,
                        $freshUser
                    ),
                403
            );

            return response()->stream(
                function () use ($output) {
                    $stream = null;

                    try {
                        $stream = fopen($output, 'rb');

                        if ($stream === false) {
                            throw new \RuntimeException(
                                'PDF sementara gagal dibuka.'
                            );
                        }

                        fpassthru($stream);
                    } finally {
                        if (is_resource($stream)) {
                            fclose($stream);
                        }

                        File::delete($output);
                    }
                },
                200,
                [
                    'Content-Type' => 'application/pdf',

                    'Content-Disposition' =>
                        'inline; filename="laporan-'
                        .$document->id.'.pdf"',

                    'Content-Length' =>
                        (string) filesize($output),

                    'Cache-Control' =>
                        'private, no-store, no-cache, '
                        .'max-age=0, must-revalidate',

                    'Pragma' => 'no-cache',
                    'Expires' => '0',
                    'Accept-Ranges' => 'none',
                    'X-Content-Type-Options' => 'nosniff',
                    'Vary' => 'Cookie',
                ]
            );
        } catch (\Throwable $exception) {
            if ($output) {
                File::delete($output);
            }

            if ($exception instanceof HttpExceptionInterface) {
                throw $exception;
            }

            report($exception);

            return response()->json(
                [
                    'message' =>
                        'PDF ber-watermark belum dapat dibuat. '
                        .'Hubungi pengelola dan coba kembali.',
                ],
                503,
                [
                    'Cache-Control' => 'private, no-store',
                ]
            );
        }
    }

    private function canStream(
        Document $document,
        User $user
    ): bool {
        return $user->permits('review_uploads')
            || $user->permits('manage_documents')
            || (
                $document->isPublished()
                && $user->hasAccessToDocument($document->id)
            );
    }

    public function preview($id)
    {
        $document = Document::with([
            'category',
            'uploader',
            'likes',
            'bookmarks',
        ])->findOrFail($id);

        $user = auth()->user();

        $canReview = $user->permits('review_uploads')
            || $user->permits('manage_documents');

        if (! $canReview) {
            if (
                $document->isPublished()
                && $user->hasAccessToDocument($document->id)
            ) {
                return redirect()->route(
                    'student.document.show',
                    $document->id
                );
            }

            return redirect()
                ->route('home')
                ->with(
                    'error',
                    'Kepemilikan laporan tidak memberikan izin baca. '
                    .'Ajukan akses baca terlebih dahulu.'
                );
        }

        return view(
            'student-document-detail',
            compact('document')
        );
    }
}