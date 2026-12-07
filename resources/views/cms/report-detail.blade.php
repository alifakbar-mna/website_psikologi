<template id="{{ $detailId }}">
    <dl class="grid grid-cols-2 gap-x-5 gap-y-4 text-sm">
        @foreach([
            'Kategori' => $doc->category?->name ?? '—',
            'Jenis kasus' => $doc->case_type,
            'Tahun kasus' => $doc->tahun,
            'Angkatan pembuat' => $doc->angkatan_pembuat ?? '—',
            'Dosen pembimbing' => $doc->dosen_pembimbing ?: '—',
            'Pengunggah' => $doc->uploaded_by === auth()->id()
                ? auth()->user()->name
                : ($doc->uploader?->name ?? '—'),
            'Tanggal upload' => $doc->created_at?->format('d M Y H:i') ?? '—',
        ] as $label => $value)
            <div class="min-w-0">
                <dt class="text-xs text-slate-400">{{ $label }}</dt>
                <dd class="text-slate-700 font-medium mt-1 break-words">
                    {{ $value }}
                </dd>
            </div>
        @endforeach

        @if($privateDetails)
            <div>
                <dt class="text-xs text-slate-400">Status review</dt>
                <dd class="text-slate-700 font-medium mt-1">
                    {{ $doc->reviewLabel() }}
                </dd>
            </div>
        @endif
    </dl>

    <section class="border-t border-slate-100 pt-4 mt-5">
        <h3 class="text-xs font-bold text-slate-500 uppercase tracking-wider">
            Deskripsi laporan
        </h3>

        <p class="mt-3 text-sm leading-7 text-slate-600 whitespace-pre-wrap break-words">{{ $doc->description ?: 'Belum ada deskripsi.' }}</p>
    </section>

    @if($privateDetails && $doc->review_note)
        <section class="mt-5 bg-amber-50 border border-amber-100 rounded-xl p-4">
            <h3 class="text-xs font-bold text-amber-800">
                Catatan reviewer
            </h3>

            <p class="text-sm text-amber-900 mt-2 whitespace-pre-wrap break-words">{{ $doc->review_note }}</p>
        </section>
    @endif
</template>