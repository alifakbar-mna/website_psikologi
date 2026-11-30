@extends('layouts.app', [
    'title' => [
        'mine' => 'Laporan Saya',
        'review' => 'Review Upload',
        'manage' => 'Kelola Laporan',
    ][$mode],
])

@section('content')
<div class="max-w-7xl mx-auto space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">
                {{ [
                    'mine' => 'Laporan Saya',
                    'review' => 'Review Upload',
                    'manage' => 'Kelola Laporan',
                ][$mode] }}
            </h1>

            <p class="text-xs text-slate-500 mt-2">
                {{ $mode === 'review'
                    ? 'Baca PDF lalu tinjau laporan. Klik kartu untuk metadata dan deskripsi lengkap.'
                    : 'Klik kartu untuk detail laporan, status, dan catatan reviewer.' }}
            </p>
        </div>

        @if(
            $mode === 'mine'
            && auth()->user()->hasUploadPermission()
        )
            <a
                href="{{ route('lecturer.upload') }}"
                class="px-4 py-2.5 rounded-xl bg-sage-600 text-white text-xs font-bold"
            >
                + Upload Laporan
            </a>
        @endif
    </div>

    @if($mode === 'manage')
        <form
            method="GET"
            action="{{ route('reports.manage') }}"
            class="flex gap-2 max-w-lg"
        >
            <input
                name="search"
                value="{{ request('search') }}"
                placeholder="Cari judul laporan"
                aria-label="Cari judul laporan"
                class="flex-1 min-w-0 border rounded-xl p-3 text-sm bg-white"
            >

            <button
                class="px-5 rounded-xl bg-sage-600 text-white text-xs font-bold"
            >
                Cari
            </button>
        </form>
    @endif

    <p class="text-xs text-slate-400">
        {{ $documents->total() }} laporan
    </p>

    @if($documents->isNotEmpty())
        <div
            class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4 gap-4 items-start"
        >
            @foreach($documents as $doc)
                @include('cms.document-card', [
                    'doc' => $doc,
                    'cardMode' => $mode,
                ])
            @endforeach
        </div>
    @else
        <div
            class="bg-white border rounded-2xl p-10 text-center text-sm text-slate-400"
        >
            Belum ada laporan pada daftar ini.
        </div>
    @endif

    {{ $documents->links() }}
</div>

@include('cms.report-ui')
@endsection