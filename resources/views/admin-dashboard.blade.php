@extends('layouts.app', ['title' => 'Dashboard'])

@section('content')
@php
    $metrics = \App\Http\Controllers\AdminController::METRICS;

    $icons = [
        'visitor' => 'users',
        'visits' => 'footprints',
        'reads' => 'book-open',
        'documents' => 'files',
        'pending' => 'clock',
    ];

    $maximum = max(1, collect($trend)->max('total'));
@endphp

<div class="max-w-7xl mx-auto space-y-5">
    <div>
        <h1 class="text-2xl font-bold text-slate-800">
            Dashboard
        </h1>

        <p class="text-xs text-slate-400 mt-2">
            Ringkasan sepanjang waktu
        </p>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-5 gap-3">
        @foreach($metrics as $key => [$label, $description])
            @if($key === 'pending')
                @if(auth()->user()->permits('review_uploads'))
                    <a
                        href="{{ route('reports.reviews') }}"
                        title="{{ $description }}"
                        class="bg-white border rounded-2xl p-4 hover:border-sage-400 transition"
                    >
                @else
                    <div
                        title="Izin Review Upload diperlukan untuk membuka daftar."
                        class="bg-white border rounded-2xl p-4"
                    >
                @endif
            @else
                <button
                    type="button"
                    data-dashboard-stat="{{ $key }}"
                    data-label="{{ $label }}"
                    data-url="{{ route('admin.dashboard.details', $key) }}"
                    title="{{ $description }}"
                    class="text-left bg-white border rounded-2xl p-4 hover:border-sage-400 hover:shadow-sm transition"
                >
            @endif

                <div class="flex justify-between gap-2 items-start">
                    <span class="text-xs text-slate-500">
                        {{ $label }}
                    </span>

                    <i
                        data-lucide="{{ $icons[$key] }}"
                        class="w-4 h-4 text-sage-600 shrink-0"
                    ></i>
                </div>

                <strong
                    class="block text-2xl font-bold text-slate-800 mt-3"
                    data-stat-value="{{ $key }}"
                >
                    {{ number_format($stats[$key]) }}
                </strong>

            @if($key === 'pending')
                @if(auth()->user()->permits('review_uploads'))
                    </a>
                @else
                    </div>
                @endif
            @else
                </button>
            @endif
        @endforeach
    </div>

    <section class="bg-white border border-slate-200 rounded-2xl p-5 space-y-4 min-w-0">
        <div class="flex flex-wrap justify-between items-start gap-4">
            <div>
                <h2 class="font-bold text-sm text-slate-700">
                    Tren Kunjungan
                </h2>

                <p class="text-xs text-slate-400 mt-1">
                    {{ $unitLabel }} ·
                    {{ $from->format('d M Y') }}
                    –
                    {{ $to->format('d M Y') }}
                </p>
            </div>

            <form
                method="GET"
                action="{{ route('admin.dashboard') }}"
                class="flex flex-wrap items-end gap-2"
            >
                <label class="text-[11px] text-slate-500">
                    Dari

                    <input
                        type="date"
                        name="start"
                        value="{{ $from->format('Y-m-d') }}"
                        min="1901-01-01"
                        max="{{ now()->format('Y-m-d') }}"
                        required
                        class="block border rounded-lg p-2 mt-1 text-xs"
                    >
                </label>

                <label class="text-[11px] text-slate-500">
                    Sampai

                    <input
                        type="date"
                        name="end"
                        value="{{ $to->format('Y-m-d') }}"
                        min="{{ $from->format('Y-m-d') }}"
                        max="{{ now()->format('Y-m-d') }}"
                        required
                        class="block border rounded-lg p-2 mt-1 text-xs"
                    >
                </label>

                <button
                    type="submit"
                    class="px-4 py-2.5 bg-sage-600 text-white rounded-lg text-xs font-bold"
                >
                    Terapkan
                </button>
            </form>
        </div>

        <div
            class="overflow-x-auto pt-5"
            aria-label="Grafik jumlah kunjungan"
        >
            <div
                class="grid gap-2"
                style="grid-template-columns:repeat({{ count($trend) }},minmax(32px,1fr));min-width:{{ count($trend) * 40 }}px"
            >
                @foreach($trend as $bar)
                    <div
                        title="{{ $bar['range'] }}: {{ $bar['total'] }} kunjungan"
                        class="text-center"
                    >
                        <div class="h-44 flex items-end justify-center border-b border-slate-100 pb-0">
                            <div
                                class="relative w-full max-w-7 rounded-t-md {{ $bar['total'] ? 'bg-sage-500' : 'bg-slate-100' }}"
                                style="height:{{ max(2, round($bar['total'] / $maximum * 140)) }}px"
                            >
                                <span
                                    class="absolute bottom-full left-1/2 -translate-x-1/2 mb-1 text-[10px] font-semibold text-slate-600"
                                    data-trend-total
                                >
                                    {{ $bar['total'] }}
                                </span>
                            </div>
                        </div>

                        <div class="text-[10px] leading-4 text-slate-400 pt-2">
                            <span class="block">
                                {{ $bar['label'][0] }}
                            </span>

                            <span class="block">
                                {{ $bar['label'][1] }}
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <p class="text-[11px] text-slate-400">
            {{ number_format(collect($trend)->sum('total')) }}
            kunjungan dalam periode ini.
        </p>
    </section>

    <section
        id="dashboard-access-panel"
        aria-labelledby="dashboard-access-title"
        data-url="{{ route('admin.dashboard.access') }}"
        class="bg-white border border-slate-200 rounded-2xl p-5 space-y-4"
    >
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2
                    id="dashboard-access-title"
                    class="font-bold text-sm text-slate-700"
                >
                    Pemantauan Akses
                </h2>

                <p class="text-xs text-slate-400 mt-1">
                    Izin sementara berdasarkan penerima dan masa berlakunya.
                </p>
            </div>

            <button
                id="access-refresh"
                type="button"
                class="px-3 py-2 border rounded-lg text-xs font-semibold text-sage-700"
            >
                Muat Ulang
            </button>
        </div>

        <p
            id="access-loading"
            role="status"
            aria-live="polite"
            class="text-xs text-slate-500"
        >
            Memuat daftar akses…
        </p>

        <div id="access-panel-body" aria-busy="true"></div>
    </section>

    <div class="grid lg:grid-cols-2 gap-4">
        <section class="bg-white border rounded-2xl p-5">
            <h2
                class="text-sm font-bold text-slate-700 mb-4"
                title="Berdasarkan seluruh log READ_DOCUMENT aktif."
            >
                Dokumen Paling Sering Diakses
            </h2>

            <div class="space-y-3">
                @forelse($top as $row)
                    <div class="flex justify-between gap-4 text-xs">
                        <span class="text-slate-500 break-words">
                            {{ $titles[$row->document_id] ?? 'Dokumen tidak tersedia' }}
                        </span>

                        <strong class="text-sage-700 shrink-0">
                            {{ number_format($row->total) }}
                        </strong>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">
                        Belum ada akses dokumen.
                    </p>
                @endforelse
            </div>
        </section>

        <section class="bg-white border rounded-2xl p-5">
            <h2 class="text-sm font-bold text-slate-700 mb-4">
                Jenis Kasus Dokumen Terbit
            </h2>

            <div class="space-y-4">
                @forelse($cases as $case)
                    <div>
                        <div class="flex justify-between text-xs mb-2">
                            <span class="text-slate-500">
                                {{ $case->case_type }}
                            </span>

                            <strong class="text-sage-700">
                                {{ $case->total }}
                            </strong>
                        </div>

                        <div class="h-2 bg-slate-100 rounded-full overflow-hidden">
                            <div
                                class="h-full bg-sage-500 rounded-full"
                                style="width:{{ $stats['documents'] ? round($case->total / $stats['documents'] * 100) : 0 }}%"
                            ></div>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">
                        Belum ada dokumen terbit.
                    </p>
                @endforelse
            </div>
        </section>
    </div>
</div>

<dialog
    id="dashboard-details"
    class="rounded-2xl p-0 border-0 backdrop:bg-slate-900/40"
    style="width:min(48rem,calc(100vw - 2rem))"
    aria-labelledby="dashboard-details-title"
>
    <div class="flex flex-col" style="max-height:88vh">
        <header class="flex justify-between items-center gap-4 p-5 border-b shrink-0">
            <h2
                id="dashboard-details-title"
                class="font-bold text-lg"
            ></h2>

            <button
                type="button"
                data-dialog-close
                aria-label="Tutup rincian"
                class="p-2 rounded-lg hover:bg-slate-100"
            >
                ✕
            </button>
        </header>

        <div
            id="dashboard-details-body"
            class="p-5 overflow-y-auto"
        ></div>
    </div>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const dialog = document.getElementById('dashboard-details');
    const body = document.getElementById('dashboard-details-body');

    let active;

    async function load(url) {
        active?.abort();

        const controller = new AbortController();
        active = controller;

        body.textContent = 'Memuat rincian…';

        try {
            const response = await fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                signal: controller.signal
            });

            if (response.redirected) {
                window.location.assign(response.url);
                return;
            }

            if (!response.ok) {
                throw new Error();
            }

            const html = await response.text();

            if (controller.signal.aborted) {
                return;
            }

            body.innerHTML = html;
            body.scrollTop = 0;

            window.cmsNotify?.clear('dashboard-details');
        } catch (error) {
            if (error.name === 'AbortError') {
                return;
            }

            body.textContent =
                'Rincian gagal dimuat. Tutup lalu coba kembali.';

            window.cmsNotify?.error(
                'dashboard-details',
                body.textContent
            );
        }
    }

    document.querySelectorAll(
        '[data-dashboard-stat]'
    ).forEach(button => {
        button.addEventListener('click', () => {
            document.getElementById(
                'dashboard-details-title'
            ).textContent = button.dataset.label;

            dialog.showModal();
            load(button.dataset.url);
        });
    });

    body.addEventListener('click', event => {
        const link = event.target.closest('.pagination a');

        if (link) {
            event.preventDefault();
            load(link.href);
        }
    });

    dialog.addEventListener('close', () => {
        active?.abort();
    });

    const accessPanel = document.getElementById(
        'dashboard-access-panel'
    );

    const accessBody = document.getElementById(
        'access-panel-body'
    );

    const accessLoading = document.getElementById(
        'access-loading'
    );

    const refresh = document.getElementById(
        'access-refresh'
    );

    let accessUrl = accessPanel.dataset.url;
    let accessRequest;

    async function loadAccess(url) {
        accessRequest?.abort();

        const controller = new AbortController();
        accessRequest = controller;

        accessLoading.hidden = false;
        accessLoading.textContent = 'Memuat daftar akses…';

        accessBody.setAttribute('aria-busy', 'true');
        refresh.disabled = true;

        try {
            const response = await fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                signal: controller.signal
            });

            if (response.redirected) {
                window.location.assign(response.url);
                return;
            }

            if (!response.ok) {
                throw new Error();
            }

            const html = await response.text();

            if (controller.signal.aborted) {
                return;
            }

            accessBody.querySelectorAll(
                'dialog[open]'
            ).forEach(item => {
                item.close();
            });

            accessBody.innerHTML = html;
            accessUrl = url;

            accessLoading.hidden = true;

            window.cmsNotify?.clear('access-panel');
            window.lucide?.createIcons();
        } catch (error) {
            if (error.name === 'AbortError') {
                return;
            }

            accessLoading.textContent =
                'Daftar akses gagal dimuat. '
                + 'Tekan Muat Ulang untuk mencoba kembali.';

            window.cmsNotify?.error(
                'access-panel',
                accessLoading.textContent
            );
        } finally {
            if (accessRequest === controller) {
                accessBody.setAttribute('aria-busy', 'false');
                refresh.disabled = false;
            }
        }
    }

    accessBody.addEventListener('click', event => {
        const link = event.target.closest(
            '[data-access-link], [data-access-pagination] a'
        );

        if (
            link
            && !event.ctrlKey
            && !event.metaKey
            && !event.shiftKey
            && !event.altKey
        ) {
            event.preventDefault();
            loadAccess(link.href);
        }
    });

    accessBody.addEventListener('submit', event => {
        const filter = event.target.closest(
            'form[data-access-filter]'
        );

        if (!filter) {
            return;
        }

        event.preventDefault();

        const url = new URL(
            filter.action,
            window.location.href
        );

        url.search = new URLSearchParams(
            new FormData(filter)
        ).toString();

        loadAccess(url.href);
    });

    refresh.addEventListener('click', () => {
        loadAccess(accessUrl);
    });

    loadAccess(accessUrl);

    const form = document.querySelector(
        'input[name="start"]'
    ).form;

    form.elements.start.addEventListener('change', () => {
        form.elements.end.min = form.elements.start.value;
    });
});
</script>
@endsection