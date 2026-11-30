@php
    $cardMode = $cardMode ?? 'catalog';

    $privateDetails = in_array(
        $cardMode,
        ['mine', 'manage', 'review'],
        true
    );

    $detailId = 'report-detail-'.$cardMode.'-'.$doc->id;

    $statusStyle = match ($doc->review_status) {
        'approved' => 'bg-emerald-50 text-emerald-700',
        'needs_revision' => 'bg-amber-50 text-amber-800',
        'rejected' => 'bg-rose-50 text-rose-700',
        default => 'bg-slate-100 text-slate-600',
    };

    $accent = $privateDetails
        ? match ($doc->review_status) {
            'approved' => '#34d399',
            'needs_revision' => '#fbbf24',
            'rejected' => '#fb7185',
            default => 'transparent',
        }
        : 'transparent';

    $reader = auth()->user();

    $reviewer = $reader->permits('review_uploads')
        || $reader->permits('manage_documents');

    $canRead = $doc->isPublished()
        && $reader->hasAccessToDocument($doc->id);

    $canEdit = (
        $cardMode === 'manage'
        && $reader->permits('manage_documents')
    ) || (
        $cardMode === 'mine'
        && $doc->review_status === 'needs_revision'
        && $reader->permits('upload')
    );
@endphp

<article
    class="relative bg-white border border-slate-200 rounded-2xl p-4 flex flex-col gap-3 self-stretch shadow-sm hover:border-sage-400 hover:shadow-md transition min-w-0"
    style="box-shadow:inset 3px 0 0 {{ $accent }}"
>
    <button
        type="button"
        data-report-open="{{ $detailId }}"
        data-report-title="{{ $doc->title }}"
        aria-label="Lihat detail laporan {{ $doc->title }}"
        class="absolute inset-0 z-10 cursor-pointer rounded-2xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sage-500"
    >
        <span class="sr-only">Lihat detail laporan</span>
    </button>

    <div class="flex items-center justify-between gap-2">
        <span class="truncate text-[11px] font-semibold text-sage-700 bg-sage-50 rounded-lg px-2 py-1">
            {{ $doc->category?->name ?? 'Kategori diarsipkan' }}
        </span>

        <span class="text-xs text-slate-400 shrink-0">
            {{ $doc->tahun }}
        </span>
    </div>

    <h2 class="text-sm font-bold leading-5 text-slate-800 line-clamp-2 min-h-[40px] break-words">
        {{ $doc->title }}
    </h2>

    @if($privateDetails)
        <div class="flex flex-wrap gap-2 items-center">
            <span class="text-[11px] rounded-lg px-2 py-1 font-semibold {{ $statusStyle }}">
                {{ $doc->reviewLabel() }}
            </span>

            @if($cardMode === 'manage' || $doc->review_status === 'approved')
                <span class="text-[11px] text-slate-400">
                    {{ $doc->status === 'hide'
                        ? 'Disembunyikan'
                        : 'Terbuka' }}
                </span>
            @endif
        </div>
    @endif

    @if($privateDetails && $doc->review_note)
        <div class="rounded-lg px-2 py-2 {{ $statusStyle }}">
            <p
                class="text-xs leading-[18px]"
                style="display:-webkit-box;-webkit-box-orient:vertical;-webkit-line-clamp:2;overflow:hidden;max-height:36px;overflow-wrap:anywhere;"
            >Catatan: {{ $doc->review_note }}</p>
        </div>
    @else
        <p class="text-xs leading-6 text-slate-500 line-clamp-2 break-words">
            {{ \Illuminate\Support\Str::limit(
                $doc->description ?: 'Belum ada deskripsi.',
                150,
                '...'
            ) }}
        </p>
    @endif

    <div class="text-[11px] text-slate-400 space-y-1">
        <p class="truncate">
            Pembimbing: {{ $doc->dosen_pembimbing ?: '—' }}
        </p>

        <p>
            {{ $doc->case_type }}
            · Angkatan {{ $doc->angkatan_pembuat ?? '—' }}
        </p>
    </div>

    <div class="relative z-20 pointer-events-none mt-auto flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3">
        @if(!$privateDetails)
            <span class="text-xs text-slate-400 mr-auto">
                ♡ {{ $doc->likes->count() }}
            </span>
        @endif

        @if($privateDetails && $reviewer)
            <a
                href="{{ route('reports.preview', $doc->id) }}"
                class="pointer-events-auto text-xs font-bold px-3 py-2 rounded-lg bg-sage-50 text-sage-700"
            >
                Baca PDF
            </a>
        @elseif($canRead)
            <a
                href="{{ route('student.document.show', $doc->id) }}"
                class="pointer-events-auto text-xs font-bold px-3 py-2 rounded-lg bg-sage-50 text-sage-700"
            >
                Baca
            </a>
        @elseif($doc->isPublished() && $reader->permits('read') && $reader->permits('request_access'))
            <button
                type="button"
                data-access-request="{{ $doc->id }}"
                data-report-title="{{ $doc->title }}"
                class="pointer-events-auto text-xs font-bold px-3 py-2 rounded-lg bg-amber-50 text-amber-700"
            >
                Ajukan Izin Baca
            </button>
        @else
            <span class="text-[11px] text-slate-400">
                {{ $doc->review_status === 'approved'
                    ? 'Izin baca belum aktif'
                    : 'PDF belum tersedia untuk dibaca' }}
            </span>
        @endif

        @if($canEdit)
            <a
                href="{{ route('reports.edit', $doc->id) }}"
                class="pointer-events-auto text-xs font-bold px-3 py-2 rounded-lg border border-slate-200 text-slate-600"
            >
                {{ $cardMode === 'mine' ? 'Perbaiki' : 'Edit' }}
            </a>
        @endif

        @if($cardMode === 'review')
            @if($doc->uploaded_by === auth()->id())
                <span class="text-[11px] text-amber-700">
                    Perlu reviewer lain
                </span>
            @else
                <button
                    type="button"
                    data-review-open="review-form-{{ $doc->id }}"
                    data-review-id="{{ $doc->id }}"
                    class="pointer-events-auto text-xs font-bold px-3 py-2 rounded-lg bg-sage-600 text-white"
                >
                    Tinjau
                </button>
            @endif
        @endif
    </div>
</article>

@include(
    'cms.report-detail',
    compact('doc', 'detailId', 'privateDetails')
)

@if($cardMode === 'review' && $doc->uploaded_by !== auth()->id())
    <template id="review-form-{{ $doc->id }}">
        <form
            action="{{ route('reports.decide', $doc->id) }}"
            method="POST"
            class="space-y-4"
            data-review-form
        >
            @csrf

            <input
                type="hidden"
                name="revision"
                value="{{ $doc->revision }}"
            >

            <input
                type="hidden"
                name="_review_id"
                value="{{ $doc->id }}"
            >

            <p class="text-sm font-semibold text-slate-700 break-words">
                {{ $doc->title }}
            </p>

            <label class="block text-xs font-semibold text-slate-600">
                Keputusan

                <select
                    name="decision"
                    required
                    class="block w-full border rounded-xl p-3 mt-2 text-sm"
                >
                    @foreach([
                        'approved' => 'Terima',
                        'needs_revision' => 'Perlu revisi',
                        'rejected' => 'Tolak',
                    ] as $value => $label)
                        <option
                            value="{{ $value }}"
                            @selected(
                                (string) old('_review_id') === (string) $doc->id
                                && old('decision') === $value
                            )
                        >
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </label>

            <label class="block text-xs font-semibold text-slate-600">
                Catatan (wajib untuk revisi atau penolakan)

                <textarea
                    name="note"
                    rows="4"
                    maxlength="5000"
                    class="block mt-2 border rounded-xl p-3 w-full text-sm"
                >{{ (string) old('_review_id') === (string) $doc->id ? old('note') : '' }}</textarea>
            </label>

            <button class="w-full bg-sage-600 text-white rounded-xl py-3 text-sm font-bold">
                Simpan Keputusan
            </button>
        </form>
    </template>
@endif