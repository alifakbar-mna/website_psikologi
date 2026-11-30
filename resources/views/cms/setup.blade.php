@extends('layouts.app', ['title' => 'Persiapan & Cleaning'])

@section('content')
<div class="max-w-5xl mx-auto space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-amber-700">
                Super Admin · Lokal
            </p>

            <h1 class="text-2xl font-bold text-slate-800 mt-1">
                Persiapan & Cleaning
            </h1>

            <p class="text-xs text-slate-500 mt-2">
                Cleaning memindahkan data aktif ke arsip.
                Tidak menghapus baris database atau PDF.
            </p>
        </div>

        <div class="flex gap-2 text-xs font-bold">
            <a
                href="{{ route('admin.users') }}"
                class="px-4 py-2.5 bg-white border rounded-xl"
            >
                Kelola Anggota
            </a>

            <a
                href="{{ route('permissions.index') }}"
                class="px-4 py-2.5 bg-sage-600 text-white rounded-xl"
            >
                Hak Akses
            </a>
        </div>
    </div>

    <div
        class="bg-amber-50 border border-amber-200 text-amber-900 rounded-2xl p-4 text-xs space-y-2"
    >
        <p class="font-bold">Sebelum cleaning</p>

        <p>
            Simpan backup dan hentikan queue worker sementara.
            Akun admin dan super admin dilindungi dari
            pilihan cleaning anggota.
        </p>

        <p>
            Arsip tetap berada dalam database.
            Untuk migrasi ke SIFT nanti, ekspor data aktif
            dengan filter deleted_at IS NULL pada setiap tabel terkait.
        </p>
    </div>

    <form
        action="{{ route('setup.preview') }}"
        method="POST"
        class="bg-white border border-slate-200 rounded-2xl p-5 space-y-4"
    >
        @csrf

        <div>
            <h2 class="font-bold text-slate-800">
                Pilih data untuk diarsipkan
            </h2>

            <p class="text-xs text-slate-500 mt-1">
                Anggota dan kategori tidak dipilih otomatis.
                Data terkait akan ikut masuk pratinjau.
            </p>
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3">
            @foreach($labels as $key => $label)
                @continue($key === 'user_permissions')

                <label
                    class="flex items-start gap-3 border border-slate-200 rounded-xl p-3 cursor-pointer"
                >
                    <input
                        type="checkbox"
                        name="groups[]"
                        value="{{ $key }}"
                        @checked(in_array($key, old('groups', [
                            'documents',
                            'document_requests',
                            'temporary_permissions',
                            'bookmarks',
                            'likes',
                            'activity_logs',
                        ])))
                        class="mt-1 accent-sage-600"
                    >

                    <span>
                        <span class="block text-xs font-semibold text-slate-700">
                            {{ $label }}
                        </span>

                        <span class="block text-xs text-slate-400 mt-1">
                            {{ number_format($counts[$key]) }} data aktif
                            {{ $key === 'users'
                                ? ' total; admin dikecualikan'
                                : '' }}
                        </span>
                    </span>
                </label>
            @endforeach
        </div>

        <p class="text-xs text-slate-500">
            Kategori yang diarsipkan akan membawa laporannya.
            Laporan atau anggota yang diarsipkan membawa
            permohonan, izin personal terkait, simpanan, dan like terkait.
            Log hanya diarsipkan jika dipilih.
        </p>

        <button
            class="px-5 py-3 bg-sage-600 text-white text-xs font-bold rounded-xl"
        >
            Lihat Pratinjau
        </button>
    </form>

    @if($preview)
        <section
            class="bg-white border-2 border-amber-300 rounded-2xl p-5 space-y-4"
        >
            <div>
                <h2 class="font-bold text-slate-800">
                    Konfirmasi pratinjau
                </h2>

                <p class="text-xs text-slate-500 mt-1">
                    Berlaku sampai
                    {{ $preview->expires_at->format('H:i') }}.
                    Data baru setelah pratinjau tidak ikut dipilih.
                </p>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                @foreach($preview->counts as $key => $total)
                    @if($total > 0)
                        <div class="p-3 bg-slate-50 rounded-xl text-xs">
                            <span class="text-slate-500">
                                {{ $labels[$key] }}
                            </span>

                            <strong class="block text-lg mt-1">
                                {{ number_format($total) }}
                            </strong>
                        </div>
                    @endif
                @endforeach
            </div>

            <form
                method="POST"
                action="{{ route('setup.archive', $preview->id) }}"
                class="space-y-3"
            >
                @csrf

                <label class="block text-xs font-semibold text-slate-600">
                    Ketik ARSIPKAN DATA TESTING

                    <input
                        name="confirmation"
                        required
                        autocomplete="off"
                        placeholder="ARSIPKAN DATA TESTING"
                        class="block mt-2 border rounded-xl p-3 w-full text-sm"
                    >
                </label>

                <button
                    class="px-5 py-3 rounded-xl bg-amber-600 text-white text-xs font-bold"
                >
                    Arsipkan Sesuai Pratinjau
                </button>
            </form>
        </section>
    @endif

    <section
        class="bg-white border border-slate-200 rounded-2xl p-5 space-y-4"
    >
        <div>
            <h2 class="font-bold text-slate-800">
                Riwayat Cleaning & Pemulihan
            </h2>

            <p class="text-xs text-slate-500 mt-1">
                Pemulihan hanya mengembalikan baris dari batch tersebut.
                Izin yang sudah kedaluwarsa tetap kedaluwarsa.
            </p>
        </div>

        @forelse($batches as $batch)
            <article class="border border-slate-200 rounded-xl p-4 space-y-3">
                <div class="flex flex-wrap justify-between gap-2 text-xs">
                    <strong>
                        {{ $batch->created_at->format('d M Y H:i') }}
                    </strong>

                    <span
                        class="{{ $batch->status === 'archived'
                            ? 'text-amber-700'
                            : 'text-emerald-700' }}"
                    >
                        {{ $batch->status === 'archived'
                            ? 'Diarsipkan'
                            : 'Dipulihkan' }}
                    </span>
                </div>

                <p class="text-xs text-slate-500 break-all">
                    Batch {{ $batch->id }}
                </p>

                <p class="text-xs text-slate-500">
                    {{ number_format(array_sum($batch->counts)) }} baris
                    ·
                    {{ count($batch->items['_cancelled_review_jobs'] ?? []) }}
                    email review antrean lama dibatalkan
                </p>

                @if($batch->status === 'archived')
                    <form
                        method="POST"
                        action="{{ route('setup.restore', $batch->id) }}"
                        class="flex flex-wrap gap-2"
                    >
                        @csrf

                        <label class="flex-1 min-w-0">
                            <span class="sr-only">
                                Ketik PULIHKAN BATCH
                            </span>

                            <input
                                name="confirmation"
                                required
                                autocomplete="off"
                                placeholder="Ketik PULIHKAN BATCH"
                                class="border rounded-lg p-2.5 w-full text-xs"
                            >
                        </label>

                        <button
                            class="px-4 py-2.5 border border-sage-300 text-sage-700 rounded-lg text-xs font-bold"
                        >
                            Pulihkan Batch
                        </button>
                    </form>
                @endif
            </article>
        @empty
            <p class="text-sm text-slate-400">
                Belum ada cleaning.
            </p>
        @endforelse

        {{ $batches->links() }}
    </section>
</div>
@endsection