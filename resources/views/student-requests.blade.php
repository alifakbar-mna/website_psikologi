@extends('layouts.app', ['title' => 'Permohonan Akses'])

@section('content')
@php
    $requestOptions = [
        'baca_sistem' => 'Baca seluruh dokumen',
        'upload' => 'Izin upload laporan',
    ];

    $requestLabels = [
        'baca_sistem' => 'Baca seluruh dokumen',
        'baca_dokumen' => 'Baca dokumen tertentu',
        'upload' => 'Izin upload laporan',
    ];

    $statusLabels = [
        'pending' => 'Menunggu',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
    ];

    $selectedType = array_key_exists(
        old('request_type', 'baca_sistem'),
        $requestOptions
    )
        ? old('request_type', 'baca_sistem')
        : 'baca_sistem';
@endphp

<div class="max-w-5xl mx-auto space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-800">
            Permohonan Akses
        </h1>

        <p class="text-xs text-slate-500 mt-2">
            Ajukan izin baca atau upload dan pantau status permohonanmu.
        </p>
    </div>

    <form
        method="POST"
        action="{{ route('student.requests.store') }}"
        class="bg-white border border-slate-200 shadow-sm rounded-2xl p-6 space-y-5"
    >
        @csrf

        <h2 class="text-sm font-bold text-slate-800">
            Ajukan permohonan baru
        </h2>

        <label class="block text-xs font-bold text-slate-600">
            Jenis permohonan

            <select
                name="request_type"
                required
                class="block mt-2 w-full border border-slate-200 rounded-xl p-3 text-sm"
            >
                @foreach($requestOptions as $value => $label)
                    <option
                        value="{{ $value }}"
                        @selected($selectedType === $value)
                    >
                        {{ $label }}
                    </option>
                @endforeach
            </select>
        </label>

        <p class="text-xs text-slate-400 leading-5">
            Untuk meminta akses satu dokumen, buka katalog lalu
            pilih Ajukan Izin Baca pada dokumen tersebut.
        </p>

        <label class="block text-xs font-bold text-slate-600">
            Alasan permohonan

            <textarea
                name="reason"
                required
                maxlength="500"
                rows="4"
                placeholder="Jelaskan keperluan aksesmu."
                class="block mt-2 w-full border border-slate-200 rounded-xl p-3 text-sm"
            >{{ old('reason') }}</textarea>
        </label>

        <p class="text-xs text-slate-400">
            Maksimal 500 karakter.
        </p>

        <button
            type="submit"
            class="bg-sage-600 hover:bg-sage-700 text-white rounded-xl px-5 py-3 text-xs font-bold"
        >
            Kirim Permohonan
        </button>
    </form>

    <section class="space-y-3">
        <h2 class="text-sm font-bold text-slate-700">
            Status permohonan saya
        </h2>

        @forelse($requests as $req)
            @php
                $requestTitle = $requestLabels[$req->request_type]
                    ?? $req->request_type;

                $statusLabel = $statusLabels[$req->status]
                    ?? $req->status;

                $access = $req->accessSummary();

                $statusStyle = match ($req->status) {
                    'approved' => 'bg-emerald-50 text-emerald-700',
                    'rejected' => 'bg-rose-50 text-rose-700',
                    default => 'bg-amber-50 text-amber-700',
                };

                $accessStyle = match ($access['state'] ?? '') {
                    'active' => 'text-emerald-700',
                    'revoked' => 'text-rose-700',
                    default => 'text-slate-500',
                };
            @endphp

            <article class="relative bg-white border border-slate-200 rounded-2xl p-5 space-y-3 shadow-sm hover:border-sage-400 transition">
                <button
                    type="button"
                    data-open-dialog="request-detail-{{ $req->id }}"
                    aria-label="Lihat detail permohonan {{ $requestTitle }}"
                    class="absolute inset-0 rounded-2xl cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sage-500"
                ></button>

                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-sm font-bold text-slate-700">
                        {{ $requestTitle }}
                    </h3>

                    <span class="text-xs font-bold px-3 py-1 rounded-lg {{ $statusStyle }}">
                        {{ $statusLabel }}
                    </span>
                </div>

                @if($req->document)
                    <p class="text-xs font-semibold text-slate-600 break-words">
                        {{ $req->document->title }}
                    </p>
                @endif

                <p class="text-xs text-slate-500 line-clamp-2 break-words">
                    {{ $req->reason }}
                </p>

                @if($req->reject_reason)
                    <p class="text-xs text-rose-700 line-clamp-2 break-words">
                        Alasan penolakan: {{ $req->reject_reason }}
                    </p>
                @endif

                @if($access)
                    <p class="text-xs font-semibold {{ $accessStyle }}">
                        {{ $access['label'] }}

                        @if($access['until'])
                            · {{ $access['until']->format('d M Y H:i:s') }}
                        @endif
                    </p>
                @endif

                <p class="text-xs text-slate-400">
                    Diajukan {{ $req->created_at->format('d M Y H:i') }}
                </p>
            </article>
        @empty
            <div class="bg-white border border-slate-200 rounded-2xl p-8 text-center text-sm text-slate-400">
                Belum ada permohonan.
            </div>
        @endforelse
    </section>
</div>

@foreach($requests as $req)
    @php
        $requestTitle = $requestLabels[$req->request_type]
            ?? $req->request_type;

        $statusLabel = $statusLabels[$req->status]
            ?? $req->status;

        $access = $req->accessSummary();

        $accessStyle = match ($access['state'] ?? '') {
            'active' => 'text-emerald-700',
            'revoked' => 'text-rose-700',
            default => 'text-slate-600',
        };
    @endphp

    <dialog
        id="request-detail-{{ $req->id }}"
        aria-labelledby="request-title-{{ $req->id }}"
        class="rounded-2xl border-0 p-0"
        style="width:min(34rem,calc(100vw - 2rem))"
    >
        <div class="flex flex-col" style="max-height:85vh">
            <header class="flex justify-between items-start gap-3 p-5 border-b">
                <div>
                    <h2
                        id="request-title-{{ $req->id }}"
                        class="text-base font-bold text-slate-800"
                    >
                        {{ $requestTitle }}
                    </h2>

                    <p class="text-xs text-slate-500 mt-2">
                        Keputusan permohonan: {{ $statusLabel }}
                    </p>
                </div>

                <button
                    type="button"
                    data-dialog-close
                    aria-label="Tutup detail permohonan"
                    class="shrink-0 p-2 rounded-lg hover:bg-slate-100"
                >
                    ✕
                </button>
            </header>

            <div class="p-5 overflow-y-auto space-y-5">
                @if($req->document)
                    <div>
                        <h3 class="text-xs font-bold text-slate-500">
                            Dokumen
                        </h3>

                        <p class="text-sm text-slate-700 mt-2 break-words">
                            {{ $req->document->title }}
                        </p>
                    </div>
                @endif

                <div>
                    <h3 class="text-xs font-bold text-slate-500">
                        Alasan permohonan
                    </h3>

                    <p class="text-sm text-slate-600 mt-2 whitespace-pre-wrap break-words">{{ $req->reason }}</p>
                </div>

                @if($req->reject_reason)
                    <div class="bg-rose-50 rounded-xl p-4">
                        <h3 class="text-xs font-bold text-rose-700">
                            Alasan penolakan
                        </h3>

                        <p class="text-sm text-rose-700 mt-2 whitespace-pre-wrap break-words">{{ $req->reject_reason }}</p>
                    </div>
                @endif

                @if($access)
                    <div>
                        <h3 class="text-xs font-bold text-slate-500">
                            Status izin sementara
                        </h3>

                        <p class="text-sm font-semibold mt-2 {{ $accessStyle }}">
                            {{ $access['label'] }}
                        </p>

                        @if($access['until'])
                            <p class="text-xs text-slate-500 mt-2">
                                {{ $access['state'] === 'revoked'
                                    ? 'Dicabut pada'
                                    : 'Berlaku sampai' }}

                                {{ $access['until']->format('d M Y H:i:s') }}
                                ({{ config('app.timezone') }}).
                            </p>
                        @endif

                        @if($access['reason'])
                            <p class="text-sm text-rose-700 mt-2 whitespace-pre-wrap break-words">Alasan: {{ $access['reason'] }}</p>
                        @endif

                        @if($access['state'] === 'unknown')
                            <p class="text-xs text-slate-400 mt-2">
                                Permohonan lama ini belum terhubung
                                dengan catatan izin. Hubungi pengelola
                                untuk memastikan akses terkini.
                            </p>
                        @endif

                        <p class="text-xs text-slate-400 mt-2">
                            Status ini hanya untuk izin dari permohonan ini.
                            Izin lain dan pengaturan role tetap berlaku.
                        </p>
                    </div>
                @endif

                <p class="text-xs text-slate-400">
                    Diajukan {{ $req->created_at->format('d M Y H:i') }}
                </p>
            </div>
        </div>
    </dialog>
@endforeach
@endsection