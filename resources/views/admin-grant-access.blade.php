@extends('layouts.app', ['title' => 'Berikan Akses Sementara'])

@section('content')
@php
    $target = old('target_type', 'single');
    $duration = old('duration_type', 'default');
    $read = old('_grant_form')
        ? (bool) old('can_read', false)
        : true;
@endphp

<div class="max-w-4xl mx-auto space-y-5">
    <div>
        <h1 class="text-2xl font-bold text-slate-800">
            Berikan Akses Sementara
        </h1>

        <p class="text-xs text-slate-500 mt-2">
            Izin berlaku sampai 23:59:59 pada tanggal berakhir,
            menggunakan zona {{ config('app.timezone') }}.
        </p>
    </div>

    <form
        method="POST"
        action="{{ route('access.grant.store') }}"
        id="grant-access-form"
        class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-7 space-y-5"
    >
        @csrf
        <input type="hidden" name="_grant_form" value="1">

        <section class="space-y-3">
            <h2 class="text-sm font-bold text-slate-700">
                1. Penerima akses
            </h2>

            <div class="grid sm:grid-cols-3 gap-3">
                @foreach([
                    'single' => 'Satu akun',
                    'angkatan' => 'Per angkatan mahasiswa',
                    'all' => 'Semua mahasiswa',
                ] as $value => $label)
                    <label
                        class="flex gap-2 items-center border rounded-xl p-3 text-xs font-semibold"
                    >
                        <input
                            type="radio"
                            name="target_type"
                            value="{{ $value }}"
                            @checked($target === $value)
                        >
                        {{ $label }}
                    </label>
                @endforeach
            </div>

            <div
                id="target-single-box"
                @class(['hidden' => $target !== 'single'])
            >
                <label class="block text-xs font-semibold text-slate-600">
                    Email Google

                    <input
                        type="email"
                        name="user_email"
                        value="{{ old('user_email') }}"
                        @required($target === 'single')
                        @disabled($target !== 'single')
                        class="block mt-2 w-full border rounded-xl p-3 text-sm"
                        placeholder="nama@example.com"
                    >
                </label>
            </div>

            <div
                id="target-angkatan-box"
                @class(['hidden' => $target !== 'angkatan'])
            >
                <label class="block text-xs font-semibold text-slate-600">
                    Angkatan mahasiswa

                    <input
                        type="number"
                        name="target_angkatan"
                        value="{{ old('target_angkatan') }}"
                        min="1901"
                        max="{{ date('Y') }}"
                        @required($target === 'angkatan')
                        @disabled($target !== 'angkatan')
                        class="block mt-2 w-full border rounded-xl p-3 text-sm"
                    >
                </label>
            </div>
        </section>

        <section class="border-t pt-5 space-y-3">
            <h2 class="text-sm font-bold text-slate-700">
                2. Jenis akses
            </h2>

            <div class="grid sm:grid-cols-2 gap-3">
                <label
                    class="flex items-center gap-3 bg-slate-50 border rounded-xl p-4 text-sm"
                >
                    <input
                        type="checkbox"
                        name="can_read"
                        value="1"
                        @checked($read)
                    >
                    Izin baca
                </label>

                <label
                    class="flex items-center gap-3 bg-slate-50 border rounded-xl p-4 text-sm"
                >
                    <input
                        type="checkbox"
                        name="can_upload"
                        id="grant-upload"
                        value="1"
                        @checked(old('can_upload'))
                    >
                    Izin upload
                </label>
            </div>

            <label class="block text-xs font-semibold text-slate-600">
                Dokumen target

                <select
                    name="document_id"
                    id="grant-document"
                    class="block mt-2 border rounded-xl p-3 w-full text-sm disabled:opacity-50"
                >
                    <option value="">
                        Semua dokumen / global
                    </option>

                    @foreach($documents as $doc)
                        <option
                            value="{{ $doc->id }}"
                            @selected(old('document_id') == $doc->id)
                        >
                            {{ $doc->title }} ({{ $doc->tahun }})
                        </option>
                    @endforeach
                </select>
            </label>

            <p class="text-xs text-slate-500">
                Upload selalu berlaku global.
                Untuk baca satu dokumen sekaligus upload,
                buat dua pemberian izin terpisah.
            </p>

            <p class="text-xs text-slate-500">
                Penerima harus memiliki fitur Baca atau Upload
                yang sesuai di Hak Akses.
                Pemberian izin ditolak jika fitur tersebut dinonaktifkan.
            </p>
        </section>

        <section class="border-t pt-5 space-y-3">
            <h2 class="text-sm font-bold text-slate-700">
                3. Masa berlaku
            </h2>

            <div class="grid sm:grid-cols-2 gap-3">
                <label
                    class="flex gap-2 items-center border rounded-xl p-3 text-xs"
                >
                    <input
                        type="radio"
                        name="duration_type"
                        value="default"
                        @checked($duration === 'default')
                    >
                    3 hari ke depan · sampai 23:59:59
                </label>

                <label
                    class="flex gap-2 items-center border rounded-xl p-3 text-xs"
                >
                    <input
                        type="radio"
                        name="duration_type"
                        value="custom"
                        @checked($duration === 'custom')
                    >
                    Pilih tanggal berakhir
                </label>
            </div>

            <div
                id="duration-custom-box"
                @class(['hidden' => $duration !== 'custom'])
            >
                <label class="block text-xs font-semibold text-slate-600">
                    Tanggal berakhir

                    <input
                        type="date"
                        name="expired_at"
                        value="{{ old('expired_at') }}"
                        min="{{ now()->format('Y-m-d') }}"
                        @required($duration === 'custom')
                        @disabled($duration !== 'custom')
                        class="block mt-2 border rounded-xl p-3 w-full text-sm"
                    >
                </label>
            </div>
        </section>

        <button
            class="w-full bg-sage-600 text-white rounded-xl p-3 text-sm font-bold"
        >
            Simpan Izin Akses
        </button>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('grant-access-form');
    const upload = document.getElementById('grant-upload');
    const documentSelect = document.getElementById('grant-document');

    function visibility(id, show) {
        const box = document.getElementById(id);

        box.classList.toggle('hidden', !show);

        box.querySelectorAll('input').forEach(input => {
            input.disabled = !show;
            input.required = show;
        });
    }

    function sync() {
        const target = form.querySelector(
            '[name="target_type"]:checked'
        ).value;

        const custom = form.querySelector(
            '[name="duration_type"]:checked'
        ).value === 'custom';

        visibility('target-single-box', target === 'single');
        visibility('target-angkatan-box', target === 'angkatan');
        visibility('duration-custom-box', custom);

        documentSelect.disabled = upload.checked;

        if (upload.checked) {
            documentSelect.value = '';
        }
    }

    form.addEventListener('change', sync);
    sync();
});
</script>
@endsection