@php
    $v = $values ?? [];
    $isEditing = $editing ?? false;

    $textFields = [
        'title' => 'Judul Laporan',
        'tahun' => 'Tahun Kasus',
        'dosen_pembimbing' => 'Dosen Pembimbing',
        'angkatan_pembuat' => 'Angkatan Pembuat',
    ];
@endphp

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    @foreach($textFields as $key => $label)
        @php
            $year = in_array(
                $key,
                ['tahun', 'angkatan_pembuat'],
                true
            );
        @endphp

        <label class="block text-xs font-semibold text-slate-700">
            {{ $label }}

            @if($key === 'angkatan_pembuat')
                <span class="font-normal text-slate-400">
                    (opsional)
                </span>
            @endif

            <input
                data-field="{{ $key }}"
                name="{{ $prefix }}{{ $key }}{{ $suffix }}"
                value="{{ $v[$key] ?? ($key === 'tahun' ? date('Y') : '') }}"
                type="{{ $year ? 'number' : 'text' }}"
                @required($key !== 'angkatan_pembuat')
                @if($year)
                    min="1901"
                    max="{{ date('Y') }}"
                @else
                    maxlength="255"
                @endif
                class="block mt-2 w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-sm focus:outline-none focus:border-sage-600"
            >
        </label>
    @endforeach

    <label class="block text-xs font-semibold text-slate-700">
        Kategori

        <select
            data-field="category_id"
            name="{{ $prefix }}category_id{{ $suffix }}"
            required
            class="block mt-2 w-full bg-slate-50 border rounded-xl p-3 text-sm"
        >
            <option value="">Pilih kategori</option>

            @foreach($categories as $category)
                <option
                    value="{{ $category->id }}"
                    @selected(($v['category_id'] ?? '') == $category->id)
                >
                    {{ $category->name }}
                    {{ $category->is_hidden ? ' (disembunyikan)' : '' }}
                </option>
            @endforeach
        </select>
    </label>

    <label class="block text-xs font-semibold text-slate-700">
        Jenis Kasus

        <select
            data-field="case_type"
            name="{{ $prefix }}case_type{{ $suffix }}"
            required
            class="block mt-2 w-full bg-slate-50 border rounded-xl p-3 text-sm"
        >
            @foreach(['Individu', 'Kelompok'] as $type)
                <option
                    value="{{ $type }}"
                    @selected(($v['case_type'] ?? 'Individu') === $type)
                >
                    {{ $type }}
                </option>
            @endforeach
        </select>
    </label>
</div>

<div data-char-group>
    <label class="block text-xs font-semibold text-slate-700">
        Deskripsi Singkat Laporan Kasus

        <textarea
            data-field="description"
            data-char-limit="16000"
            name="{{ $prefix }}description{{ $suffix }}"
            rows="5"
            placeholder="Tuliskan ringkasan laporan kasus..."
            class="block mt-2 w-full bg-slate-50 border rounded-xl p-3 text-sm focus:outline-none focus:border-sage-600"
        >{{ $v['description'] ?? '' }}</textarea>
    </label>

    <div class="flex flex-wrap justify-between gap-2 text-[11px] text-slate-400 mt-2">
        <span>Batas 16.000 karakter, termasuk spasi.</span>

        <span data-char-count>
            {{ number_format(
                mb_strlen($v['description'] ?? ''),
                0,
                ',',
                '.'
            ) }} / 16.000 karakter
        </span>
    </div>

    <p
        data-char-error
        aria-live="polite"
        class="hidden text-xs text-rose-600 mt-2"
    ></p>
</div>

@if($isEditing)
    <div
        data-edit-pdf
        data-current-pdf="{{ $currentPdfLabel ?? ($v['title'] ?? 'PDF laporan') }}"
    >
        <p class="text-xs font-semibold text-slate-700">
            File PDF
        </p>

        <div class="mt-2 flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3">
            <span
                data-pdf-name
                aria-live="polite"
                title="{{ $currentPdfLabel ?? ($v['title'] ?? 'PDF laporan') }}"
                class="min-w-0 flex-1 truncate text-sm text-slate-600"
            >
                {{ $currentPdfLabel ?? ($v['title'] ?? 'PDF laporan') }}
            </span>

            <label class="relative shrink-0 cursor-pointer rounded-lg bg-white border border-slate-200 px-3 py-2 text-xs font-bold text-sage-700 focus-within:ring-2 focus-within:ring-sage-500">
                Ganti PDF

                <input
                    data-field="pdf_file"
                    name="{{ $prefix }}pdf_file{{ $suffix }}"
                    type="file"
                    accept="application/pdf,.pdf"
                    aria-label="Ganti PDF laporan"
                    class="absolute inset-0 h-full w-full cursor-pointer opacity-0"
                >
            </label>
        </div>

        <p class="mt-2 text-xs text-slate-400">
            Maksimal 10 MB per PDF.
        </p>
    </div>

    @once
        <script>
        document.addEventListener('change', event => {
            const input = event.target;

            if (
                !input.matches(
                    'input[type="file"][data-field="pdf_file"]'
                )
            ) {
                return;
            }

            const group = input.closest('[data-edit-pdf]');

            if (!group) {
                return;
            }

            const name = input.files[0]?.name
                || group.dataset.currentPdf;

            const label = group.querySelector('[data-pdf-name]');

            label.textContent = name;
            label.title = name;
        });
        </script>
    @endonce
@else
    <label class="block text-xs font-semibold text-slate-700">
        File PDF

        <input
            data-field="pdf_file"
            name="{{ $prefix }}pdf_file{{ $suffix }}"
            type="file"
            accept="application/pdf,.pdf"
            required
            class="block mt-2 w-full bg-slate-50 border rounded-xl p-3 text-sm"
        >

        <span class="block text-xs font-normal text-slate-400 mt-2">
            Maksimal 10 MB per PDF.
        </span>
    </label>
@endif