@extends('layouts.app', ['title' => 'Hak Akses'])

@section('content')
<div class="max-w-6xl mx-auto space-y-5">
    <div class="flex flex-wrap justify-between items-center gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">
                Hak Akses
            </h1>

            <p class="text-xs text-slate-500 mt-2">
                Pilih role, lalu atur izin berdasarkan urutan menu sidebar.
                Huruf dan ikon pada pengaturan sama dengan menu aplikasi.
            </p>
        </div>

        <button
            type="button"
            data-open-dialog="role-manager"
            class="px-4 py-2.5 border rounded-xl bg-white text-sage-700 text-xs font-bold"
        >
            Kelola Role
        </button>
    </div>

    <section class="bg-white border border-slate-200 rounded-2xl p-5 space-y-5">
        <form
            id="role-picker-form"
            action="{{ route('permissions.index') }}"
            method="GET"
        >
            <label class="block text-xs font-bold text-slate-600">
                Pilih role

                <select
                    id="role-picker"
                    name="role"
                    class="block mt-2 border rounded-xl p-3 text-sm w-full sm:max-w-sm"
                >
                    @foreach($roles as $item)
                        <option
                            value="{{ $item->slug }}"
                            @selected($role === $item->slug)
                        >
                            {{ $item->name }}
                        </option>
                    @endforeach
                </select>
            </label>

            <p
                class="text-xs text-slate-400 mt-2"
                id="role-picker-status"
            >
                Simpan perubahan sebelum berpindah role.
            </p>
        </form>

        <form
            id="role-permissions-form"
            action="{{ route('permissions.store') }}"
            method="POST"
            class="space-y-4 border-t pt-5"
        >
            @csrf

            <input type="hidden" name="scope" value="role">
            <input type="hidden" name="role" value="{{ $role }}">

            @foreach(config('navigation', []) as $groupLabel => $items)
                <section class="space-y-3" aria-label="{{ $groupLabel }}">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400 pt-3">
                        {{ $groupLabel }}
                    </h2>

                    <div class="space-y-3">
                        @foreach($items as $item)
                            <section
                                id="permission-menu-{{ $item['code'] }}"
                                data-permission-menu="{{ $item['code'] }}"
                                class="rounded-2xl border border-slate-200 bg-white overflow-hidden"
                            >
                                <header class="flex items-center gap-3 bg-slate-50 px-4 py-3">
                                    <span
                                        aria-hidden="true"
                                        class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-sage-100 text-xs font-bold text-sage-700"
                                    >
                                        {{ $item['code'] }}
                                    </span>

                                    <i
                                        data-lucide="{{ $item['icon'] }}"
                                        class="w-4 h-4 text-sage-600 shrink-0"
                                    ></i>

                                    <h3 class="text-sm font-bold text-slate-700">
                                        {{ $item['label'] }}
                                    </h3>
                                </header>

                                <div class="divide-y divide-slate-100">
                                    @forelse($item['controls'] as $key)
                                        @php
                                            $locked = $role === 'admin'
                                                && $key === 'manage_permissions';

                                            $checked = $locked || (
                                                old('role') === $role
                                                    ? old('permissions.'.$key) === 'allow'
                                                    : ($allowed[$key] ?? false)
                                            );
                                        @endphp

                                        @if($locked)
                                            <input
                                                type="hidden"
                                                name="permissions[{{ $key }}]"
                                                value="allow"
                                            >
                                        @endif

                                        <label class="flex items-start gap-3 px-4 py-3 cursor-pointer hover:bg-slate-50">
                                            <input
                                                type="checkbox"
                                                name="permissions[{{ $key }}]"
                                                value="allow"
                                                @checked($checked)
                                                @disabled($locked)
                                                class="mt-1 accent-sage-600"
                                            >

                                            <span class="min-w-0">
                                                <span class="block text-xs font-bold text-slate-700">
                                                    {{ config('cms.permissions.'.$key) }}
                                                </span>

                                                <span class="block text-xs leading-5 text-slate-400 mt-1">
                                                    {{ config('cms.permission_descriptions.'.$key) }}
                                                </span>

                                                @if($locked)
                                                    <span class="block text-xs text-sage-700 mt-1">
                                                        Izin inti Admin tetap aktif agar
                                                        pengelolaan akses tidak terkunci.
                                                    </span>
                                                @endif
                                            </span>
                                        </label>
                                    @empty
                                        <p class="px-4 py-3 text-xs text-slate-500 leading-6">
                                            Mengikuti izin
                                            <a
                                                href="#permission-menu-{{ $item['follows'] }}"
                                                class="font-bold text-sage-700 underline"
                                            >
                                                {{ $item['follows'] }} · Upload Laporan
                                            </a>.
                                            Tidak perlu dicentang terpisah.
                                        </p>
                                    @endforelse
                                </div>
                            </section>
                        @endforeach
                    </div>
                </section>
            @endforeach

            <button
                type="submit"
                class="px-5 py-3 bg-sage-600 text-white rounded-xl text-xs font-bold"
            >
                Simpan Izin Role
            </button>
        </form>
    </section>
</div>

<dialog
    id="role-manager"
    class="rounded-2xl p-0 border-0 backdrop:bg-slate-900/40"
    style="width:min(42rem,calc(100vw - 2rem))"
    aria-labelledby="role-manager-title"
>
    <div class="flex flex-col" style="max-height:88vh">
        <header class="flex justify-between items-center gap-3 p-5 border-b shrink-0">
            <h2 id="role-manager-title" class="font-bold text-lg">
                Kelola Role
            </h2>

            <button
                type="button"
                data-dialog-close
                aria-label="Tutup kelola role"
                class="p-2 rounded-lg hover:bg-slate-100"
            >
                ✕
            </button>
        </header>

        <div class="p-5 space-y-5 overflow-y-auto">
            <form
                method="POST"
                action="{{ route('roles.store') }}"
                class="space-y-3"
            >
                @csrf

                <h3 class="font-bold text-sm text-slate-700">
                    Tambah role
                </h3>

                <div class="grid sm:grid-cols-2 gap-3">
                    <label class="text-xs font-semibold">
                        Nama role

                        <input
                            name="name"
                            required
                            maxlength="80"
                            value="{{ old('name') }}"
                            placeholder="Nama yang ditampilkan"
                            class="block mt-2 border rounded-xl p-3 text-sm w-full"
                        >
                    </label>

                    <label class="text-xs font-semibold">
                        Kode role

                        <input
                            name="slug"
                            required
                            maxlength="32"
                            pattern="[a-z][a-z0-9_]{0,31}"
                            value="{{ old('slug') }}"
                            placeholder="huruf_kecil"
                            class="block mt-2 border rounded-xl p-3 text-sm w-full"
                        >
                    </label>
                </div>

                <p class="text-xs text-slate-400">
                    Kode dipakai saat impor Excel. Gunakan huruf kecil,
                    angka, dan garis bawah. Role baru belum memiliki izin.
                </p>

                <label class="block text-xs font-semibold">
                    Deskripsi role

                    <textarea
                        name="description"
                        maxlength="500"
                        rows="2"
                        class="block mt-2 border rounded-xl p-3 text-sm w-full"
                    >{{ old('description') }}</textarea>
                </label>

                <button
                    type="submit"
                    class="px-4 py-2.5 bg-sage-600 text-white rounded-xl text-xs font-bold"
                >
                    Tambah Role
                </button>
            </form>

            <section class="border-t pt-4 space-y-2">
                <h3 class="font-bold text-sm">Role aktif</h3>

                @foreach($roles as $item)
                    <div class="border rounded-xl p-3 flex justify-between items-start gap-3">
                        <div class="min-w-0">
                            <strong class="text-sm">
                                {{ $item->name }}
                            </strong>

                            <p class="text-xs text-slate-400">
                                {{ $item->slug }}
                            </p>

                            @if($item->description)
                                <p class="text-xs text-slate-500 mt-1 break-words">
                                    {{ $item->description }}
                                </p>
                            @endif
                        </div>

                        @if($item->is_protected)
                            <span class="text-xs text-slate-400 shrink-0">
                                Role inti
                            </span>
                        @else
                            <form
                                method="POST"
                                action="{{ route('roles.destroy', $item->id) }}"
                                data-confirm="Arsipkan role ini? Role yang masih digunakan anggota tidak dapat diarsipkan."
                            >
                                @csrf
                                @method('DELETE')

                                <button
                                    type="submit"
                                    class="text-xs text-rose-600 font-semibold"
                                >
                                    Arsipkan
                                </button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </section>

            @if($archived->isNotEmpty())
                <section class="border-t pt-4 space-y-2">
                    <h3 class="font-bold text-sm">
                        Role diarsipkan
                    </h3>

                    @foreach($archived as $item)
                        <div class="border rounded-xl p-3 flex justify-between gap-3 items-center">
                            <div>
                                <strong class="text-sm">
                                    {{ $item->name }}
                                </strong>

                                <p class="text-xs text-slate-400">
                                    {{ $item->slug }}
                                </p>
                            </div>

                            <form
                                method="POST"
                                action="{{ route('roles.restore', $item->id) }}"
                            >
                                @csrf

                                <button
                                    type="submit"
                                    class="text-xs text-sage-700 font-bold"
                                >
                                    Pulihkan Tanpa Izin
                                </button>
                            </form>
                        </div>
                    @endforeach
                </section>
            @endif
        </div>
    </div>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const picker = document.getElementById('role-picker');
    const pickerForm = document.getElementById('role-picker-form');
    const pickerStatus = document.getElementById('role-picker-status');

    picker.addEventListener('change', () => {
        pickerStatus.textContent = 'Memuat role…';
        pickerForm.requestSubmit();
    });

    const form = document.getElementById('role-permissions-form');

    form.addEventListener('change', () => {
        const checked = key => {
            const input = form.querySelector(
                `input[type="checkbox"][name="permissions[${key}]"]`
            );

            return input?.checked;
        };

        const errors = [];

        if (checked('read_all') && !checked('read')) {
            errors.push(
                'Aktifkan Baca laporan sebelum Baca tanpa izin sementara.'
            );
        }

        if (checked('upload_direct') && !checked('upload')) {
            errors.push(
                'Aktifkan Upload laporan sebelum Upload langsung.'
            );
        }

        if (errors.length) {
            window.cmsNotify?.error(
                'permission-dependency',
                errors.join(' ')
            );
        } else {
            window.cmsNotify?.clear('permission-dependency');
            window.cmsNotify?.clearField('permissions');
        }
    });

    const hasRoleErrors = @json(
        $errors->has('slug')
        || $errors->has('name')
        || $errors->has('description')
    );

    if (hasRoleErrors) {
        document.getElementById('role-manager').showModal();
    }
});
</script>
@endsection