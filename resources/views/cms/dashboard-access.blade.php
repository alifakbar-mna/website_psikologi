@php
    $canManage = auth()->user()->permits('grant_access');

    $tabs = [
        'read' => 'Akses Baca',
        'upload' => 'Akses Upload',
        'history' => 'Riwayat',
    ];

    $sourceLabels = [
        'request' => 'Permohonan disetujui',
        'direct' => 'Pemberian langsung',
    ];
@endphp

<div id="dashboard-access-content" class="space-y-4">
    <div class="flex flex-wrap gap-2" aria-label="Jenis akses">
        @foreach($tabs as $key => $label)
            <a
                href="{{ route('admin.dashboard.access', [
                    'tab' => $key,
                    'search' => $search,
                    'source' => $source,
                ]) }}"
                data-access-link
                @if($tab === $key) aria-current="page" @endif
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold border {{ $tab === $key ? 'bg-sage-600 border-sage-600 text-white' : 'bg-white border-slate-200 text-slate-500 hover:bg-slate-50' }}"
            >
                {{ $label }}

                <span class="px-2 py-0.5 rounded-full {{ $tab === $key ? 'bg-white/20' : 'bg-slate-100' }}">
                    {{ number_format($counts[$key]) }}
                </span>
            </a>
        @endforeach
    </div>

    <form
        method="GET"
        action="{{ route('admin.dashboard.access') }}"
        data-access-filter
        class="flex flex-wrap items-end gap-3"
    >
        <input type="hidden" name="tab" value="{{ $tab }}">

        <label class="flex-1 min-w-[180px] text-xs text-slate-500">
            Cari penerima

            <input
                type="search"
                name="search"
                maxlength="255"
                value="{{ $search }}"
                placeholder="Nama, email, atau angkatan"
                class="block w-full mt-2 border border-slate-200 rounded-xl p-3 text-sm"
            >
        </label>

        <label class="text-xs text-slate-500">
            Asal izin

            <select
                name="source"
                class="block mt-2 border border-slate-200 rounded-xl p-3 text-sm"
            >
                <option value="">Semua asal</option>

                <option value="request" @selected($source === 'request')>
                    Permohonan disetujui
                </option>

                <option value="direct" @selected($source === 'direct')>
                    Pemberian langsung
                </option>

                <option value="unknown" @selected($source === 'unknown')>
                    Belum tercatat
                </option>
            </select>
        </label>

        <button
            type="submit"
            class="px-4 py-3 bg-sage-600 text-white rounded-xl text-xs font-bold"
        >
            Cari
        </button>
    </form>

    <div class="grid md:grid-cols-2 xl:grid-cols-3 gap-3">
        @forelse($grants as $grant)
            @php
                $revoked = $grant->trashed();
                $expired = $grant->expired_at->lessThanOrEqualTo(now());

                $status = $revoked
                    ? 'Dicabut'
                    : ($expired ? 'Kedaluwarsa' : 'Aktif');

                $statusStyle = $revoked
                    ? 'bg-rose-50 text-rose-700'
                    : (
                        $expired
                            ? 'bg-slate-100 text-slate-500'
                            : 'bg-emerald-50 text-emerald-700'
                    );

                $isGroup = $grant->is_all_students
                    || $grant->target_angkatan !== null;

                $recipient = $grant->is_all_students
                    ? 'Seluruh Mahasiswa'
                    : (
                        $grant->target_angkatan !== null
                            ? 'Mahasiswa Angkatan '.$grant->target_angkatan
                            : ($grant->user?->name ?? 'Akun tidak tersedia')
                    );

                $types = implode(' dan ', array_filter([
                    $grant->can_read ? 'Baca' : null,
                    $grant->can_upload ? 'Upload' : null,
                ]));

                $sourceLabel = $sourceLabels[$grant->source_type]
                    ?? 'Belum tercatat';

                $percent = (int) $grant->elapsed_percent;

                $barStyle = $revoked
                    ? 'bg-rose-400'
                    : ($expired ? 'bg-slate-300' : 'bg-sage-500');
            @endphp

            <article class="bg-white border border-slate-200 rounded-2xl p-4 flex flex-col gap-4 min-w-0">
                <div class="flex justify-between items-start gap-3">
                    <div class="min-w-0">
                        <h3 class="text-sm font-bold text-slate-800 break-words">
                            {{ $recipient }}
                        </h3>

                        @if(!$isGroup && $grant->user)
                            <p class="text-xs text-slate-400 mt-1 break-all">
                                {{ $grant->user->email }}
                            </p>

                            @if($grant->user->trashed())
                                <p class="text-xs text-rose-600 mt-1">
                                    Akun penerima diarsipkan
                                </p>
                            @endif
                        @endif
                    </div>

                    <span class="shrink-0 px-2.5 py-1 rounded-full text-[10px] font-bold {{ $statusStyle }}">
                        {{ $status }}
                    </span>
                </div>

                <dl class="space-y-2 text-xs">
                    <div>
                        <dt class="text-slate-400">Jenis izin</dt>
                        <dd class="text-slate-700 mt-1">{{ $types }}</dd>
                    </div>

                    <div>
                        <dt class="text-slate-400">Cakupan dokumen</dt>

                        <dd class="text-slate-700 mt-1 break-words">
                            @if($grant->document_id)
                                {{ $grant->document?->title ?? 'Dokumen tidak tersedia' }}
                            @else
                                {{ $grant->can_read ? 'Semua dokumen yang tersedia' : 'Upload laporan' }}
                            @endif
                        </dd>
                    </div>

                    <div>
                        <dt class="text-slate-400">Asal izin</dt>
                        <dd class="text-slate-700 mt-1">
                            {{ $sourceLabel }}

                            @if($grant->document_request_id)
                                · Permohonan #{{ $grant->document_request_id }}
                            @endif
                        </dd>
                    </div>

                    <div>
                        <dt class="text-slate-400">Diberikan oleh</dt>
                        <dd class="text-slate-700 mt-1">
                            {{ $grant->grantor?->name ?? 'Akun tidak tersedia' }}
                        </dd>
                    </div>
                </dl>

                <div class="space-y-2">
                    <div class="flex justify-between gap-3 text-[11px]">
                        <span class="text-slate-500">Waktu terpakai</span>

                        <strong class="text-slate-700">
                            {{ $percent }}%
                        </strong>
                    </div>

                    <div
                        role="progressbar"
                        aria-label="Masa akses yang sudah terpakai"
                        aria-valuemin="0"
                        aria-valuemax="100"
                        aria-valuenow="{{ $percent }}"
                        class="h-2 bg-slate-100 rounded-full overflow-hidden"
                    >
                        <div
                            class="h-full rounded-full {{ $barStyle }}"
                            style="width:{{ $percent }}%"
                        ></div>
                    </div>

                    <div class="flex justify-between gap-3 text-[10px] text-slate-400">
                        <span>{{ $grant->created_at->format('d M Y') }}</span>
                        <span>{{ $grant->expired_at->format('d M Y') }}</span>
                    </div>

                    <p class="text-[11px] text-slate-500 leading-5">
                        Berakhir:
                        {{ $grant->expired_at->format('d M Y H:i:s') }}
                        ({{ config('app.timezone') }})
                    </p>

                    @if($revoked)
                        <p class="text-[11px] text-rose-600 leading-5">
                            Dicabut:
                            {{ $grant->deleted_at->format('d M Y H:i:s') }}
                        </p>

                        @if($grant->revocation_reason)
                            <p class="text-xs text-slate-500 break-words">
                                Alasan: {{ $grant->revocation_reason }}
                            </p>
                        @endif
                    @endif
                </div>

                @if($canManage && !$revoked && !$expired)
                    <div class="mt-auto pt-3 border-t flex flex-wrap gap-2">
                        <button
                            type="button"
                            data-open-dialog="access-edit-{{ $grant->id }}"
                            class="px-3 py-2 rounded-lg bg-sage-50 text-sage-700 text-xs font-bold"
                        >
                            Ubah Masa Akses
                        </button>

                        <button
                            type="button"
                            data-open-dialog="access-revoke-{{ $grant->id }}"
                            class="px-3 py-2 rounded-lg bg-rose-50 text-rose-600 text-xs font-bold"
                        >
                            Cabut Akses
                        </button>
                    </div>
                @endif
            </article>
        @empty
            <div class="md:col-span-2 xl:col-span-3 border border-dashed rounded-2xl p-8 text-center">
                <p class="text-sm text-slate-400">
                    Tidak ada izin yang sesuai dengan pencarian.
                </p>
            </div>
        @endforelse
    </div>

    <div data-access-pagination>
        {{ $grants->links() }}
    </div>

    @if($canManage)
        @foreach($grants as $grant)
            @continue($grant->trashed() || $grant->expired_at->lessThanOrEqualTo(now()))

            @php
                $isGroup = $grant->is_all_students
                    || $grant->target_angkatan !== null;

                $recipient = $grant->is_all_students
                    ? 'Seluruh Mahasiswa'
                    : (
                        $grant->target_angkatan !== null
                            ? 'Mahasiswa Angkatan '.$grant->target_angkatan
                            : ($grant->user?->name ?? 'Akun tidak tersedia')
                    );
            @endphp

            <dialog
                id="access-edit-{{ $grant->id }}"
                aria-labelledby="access-edit-title-{{ $grant->id }}"
                class="rounded-2xl border-0 p-0"
                style="width:min(32rem,calc(100vw - 2rem))"
            >
                <div class="p-5 max-h-[85vh] overflow-y-auto">
                    <header class="flex justify-between items-center gap-3">
                        <h3
                            id="access-edit-title-{{ $grant->id }}"
                            class="text-lg font-bold"
                        >
                            Ubah Masa Akses
                        </h3>

                        <button
                            type="button"
                            data-dialog-close
                            aria-label="Tutup"
                            class="p-2"
                        >✕</button>
                    </header>

                    <p class="text-sm text-slate-500 mt-3 break-words">
                        {{ $recipient }}
                    </p>

                    @if($isGroup)
                        <p class="text-xs text-amber-700 bg-amber-50 rounded-xl p-3 mt-3">
                            Perubahan ini berlaku untuk seluruh penerima
                            dalam kelompok tersebut.
                        </p>
                    @endif

                    @if($grant->can_read && $grant->can_upload)
                        <p class="text-xs text-amber-700 mt-3">
                            Izin ini mencakup Baca dan Upload.
                            Perubahan masa berlaku memengaruhi keduanya.
                        </p>
                    @endif

                    <form
                        method="POST"
                        action="{{ route('admin.dashboard.access.update', $grant->id) }}"
                        class="space-y-4 mt-4"
                    >
                        @csrf
                        @method('PUT')

                        <input
                            type="hidden"
                            name="version"
                            value="{{ $grant->access_version }}"
                        >

                        <label class="block text-xs font-semibold text-slate-600">
                            Tanggal berakhir baru

                            <input
                                type="date"
                                name="expired_date"
                                required
                                min="{{ now()->format('Y-m-d') }}"
                                value="{{ $grant->expired_at->format('Y-m-d') }}"
                                class="block w-full border rounded-xl p-3 mt-2 text-sm"
                            >
                        </label>

                        <p class="text-xs text-slate-400">
                            Pilih tanggal lebih awal untuk memotong durasi,
                            atau lebih akhir untuk memperpanjang.
                            Jam berakhir otomatis 23.59.59.
                        </p>

                        <label class="block text-xs font-semibold text-slate-600">
                            Alasan perubahan

                            <textarea
                                name="reason"
                                required
                                maxlength="1000"
                                rows="3"
                                class="block w-full border rounded-xl p-3 mt-2 text-sm"
                            ></textarea>
                        </label>

                        <button
                            type="submit"
                            class="px-4 py-3 bg-sage-600 text-white rounded-xl text-xs font-bold"
                        >
                            Simpan Perubahan
                        </button>
                    </form>
                </div>
            </dialog>

            <dialog
                id="access-revoke-{{ $grant->id }}"
                aria-labelledby="access-revoke-title-{{ $grant->id }}"
                class="rounded-2xl border-0 p-0"
                style="width:min(32rem,calc(100vw - 2rem))"
            >
                <div class="p-5 max-h-[85vh] overflow-y-auto">
                    <header class="flex justify-between items-center gap-3">
                        <h3
                            id="access-revoke-title-{{ $grant->id }}"
                            class="text-lg font-bold"
                        >
                            Cabut Akses
                        </h3>

                        <button
                            type="button"
                            data-dialog-close
                            aria-label="Tutup"
                            class="p-2"
                        >✕</button>
                    </header>

                    <p class="text-sm text-slate-500 mt-3 break-words">
                        {{ $recipient }}
                    </p>

                    <p class="text-xs leading-6 text-slate-500 mt-3">
                        Izin ini akan dihentikan segera dan disimpan
                        dalam riwayat. Izin lain yang masih berlaku
                        tidak ikut dicabut.
                    </p>

                    @if($isGroup)
                        <p class="text-xs text-amber-700 bg-amber-50 rounded-xl p-3 mt-3">
                            Pencabutan berlaku untuk seluruh penerima
                            dalam kelompok tersebut.
                        </p>
                    @endif

                    @if($grant->can_read && $grant->can_upload)
                        <p class="text-xs text-amber-700 mt-3">
                            Pencabutan menghentikan Baca dan Upload
                            yang berasal dari izin ini.
                        </p>
                    @endif

                    <form
                        method="POST"
                        action="{{ route('admin.dashboard.access.destroy', $grant->id) }}"
                        class="space-y-4 mt-4"
                    >
                        @csrf
                        @method('DELETE')

                        <input
                            type="hidden"
                            name="version"
                            value="{{ $grant->access_version }}"
                        >

                        <label class="block text-xs font-semibold text-slate-600">
                            Alasan pencabutan

                            <textarea
                                name="reason"
                                required
                                maxlength="1000"
                                rows="3"
                                class="block w-full border rounded-xl p-3 mt-2 text-sm"
                            ></textarea>
                        </label>

                        <button
                            type="submit"
                            class="px-4 py-3 bg-rose-600 text-white rounded-xl text-xs font-bold"
                        >
                            Ya, Cabut Akses
                        </button>
                    </form>
                </div>
            </dialog>
        @endforeach
    @endif
</div>