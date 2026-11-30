@extends('layouts.app', ['title' => 'Simpanan Saya'])

@section('content')
<div class="max-w-7xl mx-auto space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">
                Simpanan Saya
            </h1>

            <p class="text-xs text-slate-500 mt-2">
                Klik kartu untuk detail laporan.
                Izin baca tetap mengikuti akses yang berlaku.
            </p>
        </div>

        @if(auth()->user()->permits('catalog'))
            <a
                href="{{ route('student.catalog') }}"
                class="text-xs text-sage-700 font-bold px-4 py-2.5 border border-sage-200 rounded-xl bg-white"
            >
                Buka Katalog
            </a>
        @endif
    </div>

    <p class="text-xs text-slate-400">
        {{ $documents->total() }} laporan tersimpan
    </p>

    @if($documents->isNotEmpty())
        <div
            class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4 gap-4 items-start"
        >
            @foreach($documents as $doc)
                @include('cms.document-card', [
                    'doc' => $doc,
                    'cardMode' => 'saved',
                ])
            @endforeach
        </div>
    @else
        <div class="bg-white border rounded-2xl p-10 text-center">
            <h2 class="font-bold text-slate-700">
                Belum ada laporan tersimpan
            </h2>

            <p class="text-sm text-slate-400 mt-2">
                Laporan yang disembunyikan atau belum diterima
                tidak ditampilkan di sini.
            </p>
        </div>
    @endif

    {{ $documents->links() }}
</div>

@include('cms.report-ui')
@endsection