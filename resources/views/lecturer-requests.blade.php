@extends('layouts.app', ['title' => 'Persetujuan Akses'])

@section('content')
@php
    $types = [
        'baca_sistem' => 'Baca seluruh dokumen',
        'baca_dokumen' => 'Baca dokumen tertentu',
        'upload' => 'Upload laporan',
    ];
@endphp

<div class="max-w-6xl mx-auto space-y-5">
    <div>
        <h1 class="text-2xl font-bold text-slate-800">
            Persetujuan Akses
        </h1>

        <p class="text-xs text-slate-500 mt-2">
            Tinjau izin baca dan upload.
            Pemeriksaan isi laporan ada di Review Upload.
        </p>
    </div>

    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">
        Menunggu persetujuan ({{ $pendingRequests->count() }})
    </h2>

    <div class="grid md:grid-cols-2 gap-4">
        @forelse($pendingRequests as $req)
            <article
                class="bg-white border border-amber-200 rounded-2xl p-5 space-y-4 shadow-sm"
            >
                <div class="flex justify-between gap-2">
                    <span
                        class="px-2 py-1 bg-amber-50 text-amber-700 rounded-lg text-xs font-bold"
                    >
                        {{ $types[$req->request_type] ?? $req->request_type }}
                    </span>

                    <span class="text-xs text-slate-400">
                        {{ $req->created_at->diffForHumans() }}
                    </span>
                </div>

                <div>
                    <h3 class="font-bold text-sm text-slate-700">
                        {{ $req->user?->name ?? 'Akun tidak tersedia' }}
                    </h3>

                    <p class="text-xs text-slate-500 break-all">
                        {{ $req->user?->email }}
                    </p>

                    <p class="text-xs text-slate-400 mt-1">
                        Angkatan {{ $req->user?->angkatan ?: '—' }}
                        {{ $req->user?->trashed()
                            ? ' · Akun diarsipkan'
                            : '' }}
                    </p>
                </div>

                <div
                    class="bg-slate-50 rounded-xl border border-slate-100 p-3 text-xs space-y-2"
                >
                    <p>
                        <strong>Target:</strong>
                        {{ $req->document?->title
                            ?? ($req->request_type === 'upload'
                                ? 'Upload laporan'
                                : 'Seluruh dokumen') }}
                    </p>

                    <p class="text-slate-500 whitespace-pre-wrap break-words"><strong>Alasan:</strong> {{ $req->reason }}</p>
                </div>

                <div class="flex gap-2 pt-3 border-t">
                    @foreach([
                        'approved' => 'Setujui',
                        'rejected' => 'Tolak',
                    ] as $value => $label)
                        <button
                            type="button"
                            data-decision="{{ $value }}"
                            data-id="{{ $req->id }}"
                            data-name="{{ $req->user?->name }}"
                            data-url="{{ route('lecturer.requests.process', $req->id) }}"
                            @class([
                                'flex-1 rounded-xl py-2.5 text-xs font-bold',
                                'bg-sage-600 text-white' =>
                                    $value === 'approved',
                                'bg-rose-50 text-rose-700' =>
                                    $value === 'rejected',
                            ])
                        >
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            </article>
        @empty
            <div
                class="md:col-span-2 bg-white border rounded-2xl p-10 text-center"
            >
                <h3 class="font-bold text-slate-700">
                    Tidak ada permohonan menunggu
                </h3>

                <p class="text-xs text-slate-400 mt-2">
                    Keputusan sebelumnya tercatat di Log Aktivitas.
                </p>
            </div>
        @endforelse
    </div>
</div>

<dialog
    id="access-dialog"
    class="rounded-2xl p-0 w-full max-w-md backdrop:bg-slate-900/40"
>
    <form
        id="access-decision-form"
        method="POST"
        class="p-6 space-y-4"
    >
        @csrf

        <input type="hidden" name="status" id="decision-status">
        <input type="hidden" name="_request_id" id="decision-id">

        <div class="flex justify-between items-center gap-3">
            <h2
                id="decision-heading"
                class="font-bold text-lg text-slate-800"
            ></h2>

            <button
                type="button"
                data-close-dialog
                aria-label="Tutup"
                class="p-2 rounded-lg hover:bg-slate-100"
            >
                ✕
            </button>
        </div>

        <p
            id="decision-member"
            class="text-sm text-slate-500 break-words"
        ></p>

        <div id="approval-fields" class="hidden space-y-3">
            <p class="text-xs text-slate-500">
                Izin berakhir pukul <strong>23:59:59</strong>
                ({{ config('app.timezone') }}).
            </p>

            <div class="flex gap-2 flex-wrap">
                @foreach([
                    7 => '1 Mgg',
                    30 => '1 Bln',
                    90 => '3 Bln',
                    180 => '6 Bln',
                ] as $days => $label)
                    <button
                        type="button"
                        data-days="{{ $days }}"
                        class="px-3 py-2 bg-slate-100 hover:bg-slate-200 rounded-lg text-xs font-semibold text-slate-600"
                    >
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            <label class="block text-xs font-semibold text-slate-600">
                Tanggal berakhir

                <input
                    type="date"
                    name="expired_date"
                    id="decision-date"
                    min="{{ now()->format('Y-m-d') }}"
                    class="block mt-2 border rounded-xl p-3 w-full text-sm"
                >
            </label>
        </div>

        <div id="rejection-fields" class="hidden">
            <label class="block text-xs font-semibold text-slate-600">
                Alasan penolakan

                <textarea
                    name="reject_reason"
                    id="decision-reason"
                    maxlength="1000"
                    rows="4"
                    class="block mt-2 border rounded-xl p-3 w-full text-sm"
                ></textarea>
            </label>
        </div>

        <div class="flex justify-end gap-2 pt-3 border-t">
            <button
                type="button"
                data-close-dialog
                class="px-4 py-2 text-sm text-slate-500"
            >
                Batal
            </button>

            <button
                class="px-5 py-2.5 bg-sage-600 text-white rounded-xl text-sm font-bold"
            >
                Simpan Keputusan
            </button>
        </div>
    </form>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const dialog = document.getElementById('access-dialog');
    const form = document.getElementById('access-decision-form');
    const date = document.getElementById('decision-date');
    const reason = document.getElementById('decision-reason');

    const serverNow = @json(now()->toIso8601String());
    const timezone = @json(config('app.timezone'));
    const loadedAt = Date.now();

    const oldId = @json((string) old('_request_id', ''));
    const oldStatus = @json(old('status', ''));
    const oldDate = @json(old('expired_date', ''));
    const oldReason = @json(old('reject_reason', ''));

    function preset(days) {
        const current = new Date(
            new Date(serverNow).getTime() + Date.now() - loadedAt
        );

        const parts = new Intl.DateTimeFormat('en-GB', {
            timeZone: timezone,
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
        }).formatToParts(current);

        const values = Object.fromEntries(
            parts.map(part => [part.type, part.value])
        );

        const target = new Date(Date.UTC(
            Number(values.year),
            Number(values.month) - 1,
            Number(values.day) + days
        ));

        date.value = target.toISOString().slice(0, 10);
    }

    function openDecision(button, restore = false) {
        form.reset();
        form.action = button.dataset.url;

        const approved = button.dataset.decision === 'approved';

        document.getElementById('decision-id').value =
            button.dataset.id;

        document.getElementById('decision-status').value =
            button.dataset.decision;

        document.getElementById('decision-heading').textContent =
            approved ? 'Setujui permohonan' : 'Tolak permohonan';

        document.getElementById('decision-member').textContent =
            button.dataset.name;

        document.getElementById('approval-fields')
            .classList.toggle('hidden', !approved);

        document.getElementById('rejection-fields')
            .classList.toggle('hidden', approved);

        date.disabled = !approved;
        date.required = approved;

        reason.disabled = approved;
        reason.required = !approved;

        preset(3);

        if (restore) {
            if (oldDate) date.value = oldDate;
            reason.value = oldReason;
        }

        dialog.showModal();
    }

    const buttons = [
        ...document.querySelectorAll('[data-decision]')
    ];

    buttons.forEach(button => {
        button.addEventListener('click', () => openDecision(button));
    });

    document.querySelectorAll('[data-days]').forEach(button => {
        button.addEventListener('click', () => {
            preset(Number(button.dataset.days));
        });
    });

    dialog.querySelectorAll('[data-close-dialog]').forEach(button => {
        button.addEventListener('click', () => dialog.close());
    });

    dialog.addEventListener('click', event => {
        if (event.target !== dialog) return;

        const box = dialog.getBoundingClientRect();

        if (
            event.clientX < box.left
            || event.clientX > box.right
            || event.clientY < box.top
            || event.clientY > box.bottom
        ) {
            dialog.close();
        }
    });

    const previous = buttons.find(button =>
        button.dataset.id === oldId
        && button.dataset.decision === oldStatus
    );

    if (previous && @json($errors->any())) {
        openDecision(previous, true);
    }
});
</script>
@endsection