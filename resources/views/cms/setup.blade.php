@extends('layouts.app', ['title' => 'Super Admin'])

@section('content')
<div class="max-w-4xl mx-auto space-y-5">
    <header class="flex flex-wrap justify-between items-start gap-4">
        <div>
            <p class="text-xs font-bold text-amber-700 uppercase tracking-widest">
                Super Admin · Persiapan Lokal
            </p>

            <h1 class="text-2xl font-bold text-slate-800 mt-2">
                Hard Cleaning
            </h1>

            <p class="text-sm text-slate-500 mt-2">
                Bersihkan seluruh data CMS tanpa arsip dan tanpa pemulihan.
            </p>
        </div>

        <form action="{{ route('logout') }}" method="POST">
            @csrf

            <button
                type="submit"
                class="px-4 py-2.5 bg-white border rounded-xl text-xs font-bold"
            >
                Keluar
            </button>
        </form>
    </header>

    <section class="bg-sage-50 border border-sage-100 rounded-2xl p-5">
        <h2 class="font-bold text-sm text-sage-800">
            Satu akun yang dipertahankan
        </h2>

        <p class="text-sm mt-2 break-words">
            {{ auth()->user()->name }}
        </p>

        <p class="text-xs text-slate-500 mt-1 break-all">
            {{ auth()->user()->email }}
        </p>

        <p class="text-xs text-slate-500 mt-3 leading-6">
            Semua akun lain ikut dihapus, termasuk Admin, Dosen,
            Mahasiswa, ASDOS, akun arsip, dan super admin lain.
            Struktur database serta riwayat migrasi tetap ada.
            Lima role bawaan disiapkan kembali.
        </p>
    </section>

    <section class="bg-white border rounded-2xl p-5 space-y-3">
        <h2 class="font-bold text-sm">
            Data database yang dibersihkan
        </h2>

        <div class="divide-y">
            @foreach($summary['tables'] as $row)
                <div class="flex justify-between gap-4 py-2.5 text-xs">
                    <span class="text-slate-500">
                        {{ $row['label'] }}
                    </span>

                    <strong>
                        {{ number_format($row['count']) }}
                    </strong>
                </div>
            @endforeach
        </div>
    </section>

    <section class="bg-white border rounded-2xl p-5 space-y-3">
        <h2 class="font-bold text-sm">
            File yang dihapus permanen
        </h2>

        @forelse($summary['files'] as $label => $count)
            <div class="flex justify-between gap-4 text-xs">
                <span class="text-slate-500">
                    {{ $label }}
                </span>

                <strong>
                    {{ number_format($count) }}
                </strong>
            </div>
        @empty
            <p class="text-xs text-slate-400">
                Tidak ada file pada folder data yang diperiksa.
            </p>
        @endforelse

        <p class="text-xs leading-6 text-slate-400">
            File kode, .env, vendor, dan backup di luar folder data
            ini tidak dihapus. Riwayat Git dibersihkan terpisah.
        </p>
    </section>

    <section class="bg-rose-50 border border-rose-200 rounded-2xl p-5 space-y-4">
        <div>
            <h2 class="font-bold text-rose-800">
                Penghapusan permanen
            </h2>

            <p class="text-xs leading-6 text-rose-700 mt-2">
                Tidak ada arsip, batch pemulihan, atau riwayat cleaning
                baru yang dibuat. Setelah selesai, hanya sesi loginmu
                yang dibuat kembali. Jika proses gagal di tengah
                penghapusan file, jalankan ulang untuk membersihkan sisanya.
            </p>
        </div>

        @if(!$maintenance)
            <div class="bg-white/70 rounded-xl p-4 text-xs leading-6">
                <strong>
                    Aplikasi belum dalam maintenance.
                </strong>

                <p>
                    Buka halaman ini setelah login super admin.
                    Hentikan worker di terminal dengan Control+C,
                    lalu jalankan:
                </p>

                <code class="block mt-2 font-bold">
                    php artisan down
                </code>

                <p class="mt-2">
                    Muat ulang halaman ini. Halaman /setup tetap dapat
                    diakses saat maintenance.
                </p>
            </div>
        @endif

        <form
            action="{{ route('setup.clean') }}"
            method="POST"
            class="space-y-4"
        >
            @csrf

            <label class="flex items-start gap-3 text-xs leading-6 text-rose-900">
                <input
                    type="checkbox"
                    name="acknowledgement"
                    value="1"
                    required
                    class="mt-1.5 accent-rose-600"
                >

                <span>
                    Saya sudah menghentikan worker dan memahami bahwa
                    seluruh data selain akun ini dihapus permanen.
                </span>
            </label>

            <label class="block text-xs font-bold text-rose-900">
                Ketik HAPUS SEMUA DATA

                <input
                    name="confirmation"
                    required
                    autocomplete="off"
                    placeholder="HAPUS SEMUA DATA"
                    class="block mt-2 w-full border border-rose-200 bg-white rounded-xl p-3 text-sm"
                >
            </label>

            <button
                type="submit"
                @disabled(!$maintenance)
                class="px-5 py-3 rounded-xl bg-rose-600 text-white text-xs font-bold disabled:opacity-40 disabled:cursor-not-allowed"
            >
                Hapus Permanen Semua Data
            </button>
        </form>
    </section>

    <p class="text-xs text-slate-500 leading-6">
        Setelah cleaning berhasil: jalankan
        <code class="font-bold">php artisan up</code>,
        lalu buka
        <a
            href="{{ route('admin.users') }}"
            class="text-sage-700 underline font-bold"
        >
            Kelola Pengguna
        </a>
        untuk membuat admin permanen.
    </p>
</div>
@endsection