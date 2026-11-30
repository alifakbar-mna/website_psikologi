<p class="mb-4 text-xs font-semibold text-slate-500">
    Menampilkan {{ $documents->count() }}
    dari {{ $documents->total() }} dokumen
    · Klik kartu untuk detail
</p>

@if($documents->isNotEmpty())
    <div
        class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4 gap-4 items-start"
    >
        @foreach($documents as $doc)
            @include('cms.document-card', [
                'doc' => $doc,
                'cardMode' => 'catalog',
            ])
        @endforeach
    </div>
@else
    <div class="bg-white border rounded-2xl p-10 text-center">
        <h2 class="font-bold text-slate-700">
            Tidak ada dokumen ditemukan
        </h2>
        <p class="text-sm text-slate-400 mt-2">
            Coba ubah kata kunci atau filter pencarian.
        </p>
    </div>
@endif

<div class="pagination pt-5">
    {{ $documents->links() }}
</div>

@include('cms.report-ui')