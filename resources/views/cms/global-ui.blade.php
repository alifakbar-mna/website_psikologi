<div
    id="cms-errors"
    popover="manual"
    role="alert"
    aria-live="polite"
    class="bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl p-4 shadow-lg"
    style="display:none;position:fixed;inset:16px 16px auto auto;margin:0;width:min(30rem,calc(100vw - 2rem));max-height:35vh;overflow:auto;z-index:2147483647"
>
    <strong class="block text-sm mb-2">Periksa kembali</strong>
    <ul
        id="cms-error-list"
        class="text-xs leading-6 list-disc pl-4"
    ></ul>
</div>

@if(session('success'))
    <div
        id="cms-success"
        role="status"
        class="fixed top-4 right-4 z-50 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl p-4 text-xs shadow-lg max-w-sm"
    >
        {{ session('success') }}
    </div>
@endif

<dialog
    id="cms-confirm-dialog"
    class="rounded-2xl p-5 border-0 backdrop:bg-slate-900/40"
    style="width:min(28rem,calc(100vw - 2rem))"
    aria-labelledby="cms-confirm-title"
>
    <h2 id="cms-confirm-title" class="text-lg font-bold">
        Konfirmasi tindakan
    </h2>

    <p
        id="cms-confirm-text"
        class="text-sm text-slate-500 leading-6 mt-3"
    ></p>

    <div class="flex justify-end gap-2 mt-5">
        <button
            type="button"
            data-dialog-close
            class="px-4 py-2 text-sm text-slate-500"
        >
            Batal
        </button>

        <button
            id="cms-confirm-yes"
            type="button"
            class="px-4 py-2 bg-rose-600 text-white rounded-xl text-sm font-bold"
        >
            Lanjutkan
        </button>
    </div>
</dialog>

<script>
(() => {
    const panel = document.getElementById('cms-errors');
    const list = document.getElementById('cms-error-list');
    const problems = new Map();

    const server = @json(session('cms_validation_messages', $errors->getMessages()));
    const failed = @json(session('cms_failed_rules', []));
    const sessionError = @json(session('error'));

    const toName = key => key.split('.').reduce(
        (result, part, index) => (
            index ? result + '[' + part + ']' : part
        ),
        ''
    );

    function fields(key) {
        return [
            ...document.getElementsByName(toName(key)),
            ...document.getElementsByName(toName(key) + '[]')
        ];
    }

    function value(field) {
        if (field.type === 'file') {
            return [...field.files]
                .map(file => file.name + ':' + file.size)
                .join('|');
        }

        return field.value + ':' + field.checked;
    }

    Object.entries(server).forEach(([key, messages]) => {
        problems.set('server:' + key, {
            key,
            messages,
            initial: fields(key).map(value).join('|'),
            rules: failed[key] || {}
        });
    });

    if (sessionError) {
        problems.set('system', {
            messages: [sessionError]
        });
    }

    function render() {
        list.replaceChildren();

        const messages = [
            ...new Set(
                [...problems.values()]
                    .flatMap(item => item.messages)
            )
        ];

        messages.forEach(message => {
            const item = document.createElement('li');
            item.textContent = message;
            list.append(item);
        });

        if (!messages.length) {
            try {
                panel.hidePopover?.();
            } catch {}

            panel.style.display = 'none';
            return;
        }

        panel.style.display = 'block';

        try {
            panel.hidePopover?.();
            panel.showPopover?.();
        } catch {}
    }

    function localValid(field, rules) {
        const names = Object.keys(rules);

        const supported = [
            'Required',
            'RequiredIf',
            'Email',
            'Integer',
            'Between',
            'Min',
            'Max',
            'In',
            'Regex'
        ];

        if (
            !names.length
            || names.some(name => !supported.includes(name))
        ) {
            return false;
        }

        if (!field.validity.valid) {
            return false;
        }

        for (const [rule, args] of Object.entries(rules)) {
            if (
                (rule === 'Required' || rule === 'RequiredIf')
                && !field.value.trim()
            ) {
                return false;
            }

            if (rule === 'In' && !args.includes(field.value)) {
                return false;
            }

            if (rule === 'Regex' && !field.pattern) {
                return false;
            }

            if (
                rule === 'Integer'
                && !Number.isInteger(Number(field.value))
            ) {
                return false;
            }

            if (rule === 'Max' || rule === 'Min') {
                const size = field.type === 'file'
                    ? (field.files[0]?.size || 0) / 1024
                    : field.type === 'number'
                        ? Number(field.value)
                        : Array.from(field.value).length;

                if (
                    rule === 'Max'
                        ? size > Number(args[0])
                        : size < Number(args[0])
                ) {
                    return false;
                }
            }

            if (
                rule === 'Between'
                && (
                    Number(field.value) < Number(args[0])
                    || Number(field.value) > Number(args[1])
                )
            ) {
                return false;
            }
        }

        return true;
    }

    function changed(event) {
        const field = event.target;

        if (!field.matches('input,select,textarea')) {
            return;
        }

        const nativeKey = 'native:' + (field.name || field.id);

        if (field.validity.valid) {
            problems.delete(nativeKey);
        } else if (field.validity.customError) {
            problems.set(nativeKey, {
                messages: [field.validationMessage]
            });
        }

        for (const [id, item] of problems) {
            if (!item.key) {
                continue;
            }

            const group = fields(item.key);

            if (
                group.length
                && group.every(input => input.disabled)
            ) {
                problems.delete(id);
                continue;
            }

            if (!group.includes(field)) {
                continue;
            }

            if (group.map(value).join('|') === item.initial) {
                continue;
            }

            if (
                group.length > 1
                && Object.keys(item.rules)
                    .every(key => key === 'Required')
                && group.some(input => input.checked)
            ) {
                problems.delete(id);
            } else if (localValid(field, item.rules)) {
                problems.delete(id);
            }
        }

        render();
    }

    document.addEventListener('input', changed);
    document.addEventListener('change', changed);

    document.addEventListener('invalid', event => {
        event.preventDefault();

        const field = event.target;

        problems.set(
            'native:' + (field.name || field.id),
            { messages: [field.validationMessage] }
        );

        render();
    }, true);

    window.cmsNotify = {
        error(key, message) {
            problems.set('custom:' + key, {
                messages: [message]
            });

            render();
        },

        clear(key) {
            problems.delete('custom:' + key);
            render();
        },

        clearField(key) {
            problems.delete('server:' + key);
            render();
        }
    };

    const sidebar = document.getElementById('cms-sidebar');
    const backdrop = document.getElementById('cms-sidebar-backdrop');

    function sidebarOpen(open) {
        if (!sidebar) {
            return;
        }

        sidebar.classList.toggle('hidden', !open);
        sidebar.classList.toggle('flex', open);

        backdrop.classList.toggle('hidden', !open);

        document.getElementById('cms-open-sidebar')
            .setAttribute('aria-expanded', String(open));
    }

    document.getElementById('cms-open-sidebar')
        ?.addEventListener('click', () => sidebarOpen(true));

    document.getElementById('cms-close-sidebar')
        ?.addEventListener('click', () => sidebarOpen(false));

    backdrop?.addEventListener(
        'click',
        () => sidebarOpen(false)
    );

    window.addEventListener('resize', () => {
        if (window.innerWidth >= 1024) {
            sidebarOpen(false);
        }
    });

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            sidebarOpen(false);
        }
    });

    document.addEventListener('click', event => {
        const open = event.target.closest('[data-open-dialog]');

        if (open) {
            document.getElementById(
                open.dataset.openDialog
            )?.showModal();
        }

        const close = event.target.closest('[data-dialog-close]');

        if (close) {
            close.closest('dialog')?.close();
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

        if (problems.size) {
            queueMicrotask(render);
        }
    });

    const confirmation = document.getElementById(
        'cms-confirm-dialog'
    );

    let pendingForm;
    let submitter;
    let approvedForm;

    document.addEventListener('submit', event => {
        const form = event.target;

        if (approvedForm === form) {
            approvedForm = null;
            return;
        }

        const inline = form.getAttribute('onsubmit') || '';

        const message = form.dataset.confirm || (
            inline.includes('confirm(')
                ? 'Arsipkan data ini? Data tetap disimpan dan tidak dihapus permanen.'
                : ''
        );

        if (!message) {
            return;
        }

        event.preventDefault();
        event.stopImmediatePropagation();

        pendingForm = form;
        submitter = event.submitter;

        if (inline.includes('confirm(')) {
            form.dataset.confirm = message;
            form.removeAttribute('onsubmit');
        }

        document.getElementById('cms-confirm-text')
            .textContent = message;

        confirmation.showModal();
    }, true);

    document.getElementById('cms-confirm-yes')
        .addEventListener('click', () => {
            const form = pendingForm;

            if (!form) {
                return;
            }

            approvedForm = form;
            confirmation.close();

            form.requestSubmit(
                submitter?.isConnected ? submitter : undefined
            );
        });

    function start() {
        const source = document.getElementById('upload-errors');

        if (source) {
            source.style.display = 'none';

            const sync = () => {
                if (
                    !source.classList.contains('hidden')
                    && source.textContent.trim()
                ) {
                    problems.set('upload', {
                        messages: source.textContent
                            .trim()
                            .split('\n')
                    });
                } else {
                    problems.delete('upload');
                }

                render();
            };

            new MutationObserver(sync).observe(source, {
                attributes: true,
                attributeFilter: ['class'],
                childList: true,
                characterData: true,
                subtree: true
            });

            sync();
        }

        const status = document.getElementById('catalogStatus');

        if (status) {
            new MutationObserver(() => {
                if (status.textContent.includes('gagal')) {
                    window.cmsNotify.error(
                        'catalog',
                        status.textContent
                    );
                } else if (!status.textContent.trim()) {
                    window.cmsNotify.clear('catalog');
                }
            }).observe(status, {
                childList: true,
                characterData: true,
                subtree: true
            });
        }

        document.querySelectorAll(
            'main > div > div.bg-rose-50'
        ).forEach(node => {
            node.style.display = 'none';
        });

        document.querySelectorAll(
            'main [role="alert"]'
        ).forEach((node, index) => {
            if (
                node.id === 'upload-errors'
                || node.id === 'pdf-placeholder'
                || node.classList.contains('hidden')
            ) {
                return;
            }

            if (node.textContent.trim()) {
                problems.set('inline:' + index, {
                    messages: [node.textContent.trim()]
                });
            }

            node.style.display = 'none';
        });

        const pdfMessage = document.getElementById(
            'pdf-error-message'
        );

        const pdfPlaceholder = document.getElementById(
            'pdf-placeholder'
        );

        if (pdfMessage && pdfPlaceholder) {
            pdfMessage.style.display = 'none';

            const syncPdf = () => {
                if (
                    !pdfPlaceholder.classList.contains('hidden')
                    && pdfMessage.textContent.trim()
                ) {
                    window.cmsNotify.error(
                        'pdf',
                        pdfMessage.textContent
                    );
                } else {
                    window.cmsNotify.clear('pdf');
                }
            };

            new MutationObserver(syncPdf).observe(
                pdfPlaceholder,
                {
                    attributes: true,
                    attributeFilter: ['class'],
                    childList: true,
                    characterData: true,
                    subtree: true
                }
            );

            syncPdf();
        }

        const readerMessage = document.getElementById(
            'reader-action-message'
        );

        if (readerMessage) {
            readerMessage.style.display = 'none';

            const syncReader = () => {
                if (readerMessage.textContent.trim()) {
                    window.cmsNotify.error(
                        'reader-action',
                        readerMessage.textContent
                    );
                } else if (
                    ![
                        ...document.querySelectorAll(
                            '#like-btn,#bookmark-btn'
                        )
                    ].some(button => button.disabled)
                ) {
                    window.cmsNotify.clear('reader-action');
                }
            };

            new MutationObserver(syncReader).observe(
                readerMessage,
                {
                    childList: true,
                    characterData: true,
                    subtree: true
                }
            );

            document.querySelectorAll(
                '#like-btn,#bookmark-btn'
            ).forEach(button => {
                new MutationObserver(syncReader).observe(
                    button,
                    {
                        attributes: true,
                        attributeFilter: ['disabled']
                    }
                );
            });

            syncReader();
        }

        window.lucide?.createIcons();
        render();

        setTimeout(() => {
            document.getElementById('cms-success')?.remove();
        }, 6000);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
</script>