@once
<dialog
    id="report-details-dialog"
    aria-labelledby="report-details-title"
    class="rounded-2xl p-0 border-0 backdrop:bg-slate-900/40"
    style="width:min(44rem,calc(100vw - 2rem))"
>
    <div class="flex flex-col" style="max-height:88vh">
        <header
            class="flex items-start justify-between gap-4 p-5 border-b border-slate-100 shrink-0"
        >
            <h2
                id="report-details-title"
                class="text-lg font-bold text-slate-800 break-words"
            ></h2>

            <button
                type="button"
                data-close-report-dialog
                aria-label="Tutup detail laporan"
                class="p-2 rounded-lg hover:bg-slate-100 shrink-0"
            >
                ✕
            </button>
        </header>

        <div id="report-details-body" class="p-5 overflow-y-auto"></div>
    </div>
</dialog>

<dialog
    id="report-review-dialog"
    aria-labelledby="report-review-title"
    class="rounded-2xl p-0 border-0 backdrop:bg-slate-900/40"
    style="width:min(32rem,calc(100vw - 2rem))"
>
    <div class="flex flex-col" style="max-height:88vh">
        <header
            class="flex items-center justify-between gap-3 p-5 border-b shrink-0"
        >
            <h2
                id="report-review-title"
                class="font-bold text-lg text-slate-800"
            >
                Tinjau Laporan
            </h2>

            <button
                type="button"
                data-close-report-dialog
                aria-label="Tutup review"
                class="p-2 rounded-lg hover:bg-slate-100"
            >
                ✕
            </button>
        </header>

        <div id="report-review-body" class="p-5 overflow-y-auto"></div>
    </div>
</dialog>

@if(auth()->user()?->permits('request_access'))
    <dialog
        id="report-access-dialog"
        aria-labelledby="report-access-title"
        class="rounded-2xl p-0 border-0 backdrop:bg-slate-900/40"
        style="width:min(32rem,calc(100vw - 2rem))"
    >
        <form
            method="POST"
            action="{{ route('student.requests.store') }}"
            class="p-5 space-y-4"
        >
            @csrf

            <input type="hidden" name="request_type" value="baca_dokumen">
            <input type="hidden" name="document_id" id="report-access-id">
            <input type="hidden" name="_access_document" id="report-access-old">

            <div class="flex justify-between items-center gap-3">
                <h2
                    id="report-access-title"
                    class="font-bold text-lg text-slate-800"
                >
                    Ajukan Izin Baca
                </h2>

                <button
                    type="button"
                    data-close-report-dialog
                    aria-label="Tutup permohonan"
                    class="p-2 rounded-lg hover:bg-slate-100"
                >
                    ✕
                </button>
            </div>

            <p
                id="report-access-name"
                class="text-sm font-semibold text-slate-600 break-words"
            ></p>

            <label class="block text-xs font-semibold text-slate-600">
                Alasan permohonan

                <textarea
                    name="reason"
                    id="report-access-reason"
                    required
                    maxlength="500"
                    rows="4"
                    class="block border rounded-xl p-3 w-full mt-2 text-sm"
                ></textarea>
            </label>

            <button
                class="w-full bg-sage-600 text-white rounded-xl py-3 text-sm font-bold"
            >
                Kirim Permohonan
            </button>
        </form>
    </dialog>
@endif

<script>
(() => {
    if (window.cmsReportUI) return;

    let counterNumber = 0;
    const number = value => value.toLocaleString('id-ID');

    function syncFields(root = document) {
        root.querySelectorAll('[data-char-group]').forEach(group => {
            const field = group.querySelector('[data-char-limit]');
            const counter = group.querySelector('[data-char-count]');
            const error = group.querySelector('[data-char-error]');

            if (!field || !counter || !error) return;

            if (
                !counter.id
                || document.getElementById(counter.id) !== counter
            ) {
                counter.id = 'report-character-count-' + (++counterNumber);
            }

            error.id = counter.id + '-error';

            field.setAttribute(
                'aria-describedby',
                counter.id + ' ' + error.id
            );

            const count = Array.from(field.value).length;
            const limit = Number(field.dataset.charLimit);
            const over = count > limit;

            const message = over
                ? `Kurangi ${number(count - limit)} karakter. `
                    + `Batas deskripsi ${number(limit)} karakter.`
                : '';

            counter.textContent =
                `${number(count)} / ${number(limit)} karakter`;

            counter.classList.toggle('text-rose-600', over);

            error.textContent = message;
            error.classList.toggle('hidden', !over);

            field.setCustomValidity(message);

            if (over) {
                field.setAttribute('aria-invalid', 'true');
            } else {
                field.removeAttribute('aria-invalid');
            }
        });
    }

    function reviewValidity(form) {
        const select = form.querySelector('[name="decision"]');
        const note = form.querySelector('[name="note"]');

        if (select && note) {
            note.required = select.value !== 'approved';
        }
    }

    function openDetails(button) {
        const template = document.getElementById(
            button.dataset.reportOpen
        );

        const dialog = document.getElementById(
            'report-details-dialog'
        );

        if (!template || !dialog) return;

        document.getElementById('report-details-title').textContent =
            button.dataset.reportTitle;

        document.getElementById('report-details-body')
            .replaceChildren(template.content.cloneNode(true));

        dialog.showModal();
    }

    function openReview(button) {
        const template = document.getElementById(
            button.dataset.reviewOpen
        );

        const dialog = document.getElementById(
            'report-review-dialog'
        );

        if (!template || !dialog) return;

        const body = document.getElementById('report-review-body');

        body.replaceChildren(template.content.cloneNode(true));

        reviewValidity(body.querySelector('form'));

        dialog.showModal();
    }

    function openAccess(button, restore = false) {
        const dialog = document.getElementById(
            'report-access-dialog'
        );

        if (!dialog) return;

        dialog.querySelector('form').reset();

        document.getElementById('report-access-id').value =
            button.dataset.accessRequest;

        document.getElementById('report-access-old').value =
            button.dataset.accessRequest;

        document.getElementById('report-access-name').textContent =
            button.dataset.reportTitle;

        if (restore) {
            document.getElementById('report-access-reason').value =
                @json(old('reason', ''));
        }

        dialog.showModal();
    }

    document.addEventListener('click', event => {
        const close = event.target.closest(
            '[data-close-report-dialog]'
        );

        if (close) {
            close.closest('dialog').close();
            return;
        }

        const details = event.target.closest('[data-report-open]');

        if (details) {
            openDetails(details);
            return;
        }

        const review = event.target.closest('[data-review-open]');

        if (review) {
            openReview(review);
            return;
        }

        const access = event.target.closest('[data-access-request]');

        if (access) {
            openAccess(access);
            return;
        }

        if (
            event.target instanceof HTMLDialogElement
            && event.target.open
        ) {
            const box = event.target.getBoundingClientRect();

            if (
                event.clientX < box.left
                || event.clientX > box.right
                || event.clientY < box.top
                || event.clientY > box.bottom
            ) {
                event.target.close();
            }
        }
    });

    document.addEventListener('input', event => {
        if (event.target.matches('[data-char-limit]')) {
            syncFields(
                event.target.closest('[data-char-group]').parentElement
            );
        }
    });

    document.addEventListener('change', event => {
        const form = event.target.closest('[data-review-form]');

        if (form) {
            reviewValidity(form);
        }
    });

    document.addEventListener('submit', event => {
        syncFields(event.target);

        const form = event.target.closest('[data-review-form]');

        if (form) {
            reviewValidity(form);
        }
    }, true);

    function start() {
        syncFields();

        if (@json($errors->any())) {
            const reviewId = @json((string) old('_review_id', ''));

            const review = [
                ...document.querySelectorAll('[data-review-id]')
            ].find(button => button.dataset.reviewId === reviewId);

            if (review) {
                openReview(review);
                return;
            }

            const accessId = @json((string) old('_access_document', ''));

            const access = [
                ...document.querySelectorAll('[data-access-request]')
            ].find(button =>
                button.dataset.accessRequest === accessId
            );

            if (access) {
                openAccess(access, true);
            }
        }
    }

    window.cmsReportUI = { syncFields };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
</script>
@endonce