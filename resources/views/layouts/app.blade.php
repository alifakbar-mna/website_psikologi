<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    @php
        $brandName = 'Case Management System';
        $pageTitle = $title ?? $brandName;

        if (!str_contains($pageTitle, $brandName)) {
            $pageTitle .= ' | '.$brandName;
        }

        $user = auth()->user();

        $showSidebar = $user && !request()->routeIs('login');

        $pendingAccessCount = $showSidebar
            && $user->permits('approve_access')
                ? \App\Models\DocumentRequest::where(
                    'status',
                    'pending'
                )->count()
                : 0;

        $pendingReviewCount = $showSidebar
            && $user->permits('review_uploads')
                ? \App\Models\Document::where(
                    'review_status',
                    'pending'
                )->count()
                : 0;

        $groups = [
            'Referensi' => [
                ['catalog', 'student.catalog', 'compass', 'Katalog Dokumen'],
                ['bookmarks', 'student.bookmarks', 'bookmark', 'Simpanan Saya'],
            ],

            'Laporan' => [
                ['upload', 'lecturer.upload', 'upload-cloud', 'Upload Laporan'],
                ['upload', 'reports.mine', 'files', 'Laporan Saya'],
                ['review_uploads', 'reports.reviews', 'clipboard-check', 'Review Upload'],
                ['manage_documents', 'reports.manage', 'file-pen-line', 'Kelola Laporan'],
                ['manage_categories', 'lecturer.categories', 'folder-tree', 'Kelola Kategori'],
            ],

            'Persetujuan & Akses' => [
                ['request_access', 'student.requests', 'file-question', 'Permohonan Akses'],
                ['approve_access', 'lecturer.requests', 'check-square', 'Persetujuan Akses'],
                ['grant_access', 'access.grant.create', 'key-round', 'Berikan Akses'],
            ],

            'Administrasi' => [
                ['dashboard', 'admin.dashboard', 'layout-dashboard', 'Dashboard'],
                ['manage_users', 'admin.users', 'users', 'Kelola Pengguna'],
                ['manage_permissions', 'permissions.index', 'shield-check', 'Hak Akses'],
                ['activity_logs', 'admin.logs', 'history', 'Log Aktivitas'],
            ],
        ];
    @endphp

    <title>{{ $pageTitle }}</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>

    <script>
        if (window.tailwind) {
            tailwind.config = {
                theme: {
                    extend: {
                        colors: {
                            sage: {
                                50: '#f4f7f5',
                                100: '#e3ebe6',
                                200: '#c9d8ce',
                                300: '#a7bfb0',
                                400: '#7f9e8c',
                                500: '#5a7c6d',
                                600: '#4a6b5d',
                                700: '#3c554a',
                                800: '#2d3f37'
                            }
                        }
                    }
                }
            };
        }
    </script>

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap');

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        dialog::backdrop {
            background: rgba(15, 23, 42, .45);
        }

        [popover]::backdrop {
            background: transparent;
        }
    </style>
</head>

<body class="text-slate-800 antialiased min-h-screen flex bg-slate-50">
@if($showSidebar)
    <button
        id="cms-sidebar-backdrop"
        type="button"
        aria-label="Tutup navigasi"
        class="hidden lg:hidden fixed inset-0 z-30 bg-slate-950/40"
    ></button>

    <aside
        id="cms-sidebar"
        aria-label="Menu aplikasi"
        class="hidden lg:flex fixed inset-y-0 left-0 z-40 w-64 bg-white border-r border-slate-200 flex-col"
    >
        <div class="p-5 border-b shrink-0">
            <div class="flex gap-3 items-center">
                <div class="bg-sage-600 text-white p-2.5 rounded-xl">
                    <i data-lucide="book-open-check" class="w-6 h-6"></i>
                </div>

                <div>
                    <h1 class="font-bold text-sm text-sage-800">
                        Case Management System
                    </h1>

                    <p class="text-[10px] text-slate-400 mt-1">
                        Laporan Kasus Psikologi
                    </p>
                </div>
            </div>

            <button
                id="cms-close-sidebar"
                type="button"
                class="lg:hidden mt-4 text-xs text-slate-500"
            >
                Tutup Menu ×
            </button>
        </div>

        <nav
            class="flex-1 min-h-0 overflow-y-auto p-3 space-y-5"
            aria-label="Navigasi utama"
        >
            @foreach($groups as $label => $links)
                @php
                    $visible = array_filter(
                        $links,
                        fn ($link) => $user->permits($link[0])
                    );
                @endphp

                @if($visible)
                    <section>
                        <h2 class="px-3 mb-2 text-[9px] font-bold uppercase tracking-widest text-slate-400">
                            {{ $label }}
                        </h2>

                        <div class="space-y-1">
                            @foreach($visible as [$permission, $route, $icon, $text])
                                @php
                                    $badgeCount = match ($route) {
                                        'lecturer.requests' => $pendingAccessCount,
                                        'reports.reviews' => $pendingReviewCount,
                                        default => 0,
                                    };

                                    $badgeDescription = $route === 'reports.reviews'
                                        ? 'laporan menunggu review'
                                        : 'permohonan menunggu persetujuan';
                                @endphp

                                <a
                                    href="{{ route($route) }}"
                                    @if(request()->routeIs($route))
                                        aria-current="page"
                                    @endif
                                    class="flex gap-2.5 items-center px-3 py-2.5 rounded-xl text-[11px] font-semibold transition {{ request()->routeIs($route) ? 'bg-sage-50 text-sage-700' : 'text-slate-600 hover:bg-slate-50' }}"
                                >
                                    <i
                                        data-lucide="{{ $icon }}"
                                        class="w-4 h-4 shrink-0"
                                    ></i>

                                    <span class="flex-1 min-w-0">
                                        {{ $text }}
                                    </span>

                                    @if($badgeCount > 0)
                                        <span
                                            id="{{ $route === 'reports.reviews' ? 'upload-review-badge' : 'access-request-badge' }}"
                                            aria-label="{{ $badgeCount }} {{ $badgeDescription }}"
                                            title="{{ $badgeCount }} {{ $badgeDescription }}"
                                            class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full bg-amber-100 text-amber-800 text-[9px] font-bold"
                                        >
                                            {{ $badgeCount > 99 ? '99+' : $badgeCount }}
                                        </span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endif
            @endforeach

            @if($user->isSetupAdmin() && \Illuminate\Support\Facades\Route::has('setup.index'))
                <a
                    href="{{ route('setup.index') }}"
                    class="block px-3 py-2.5 bg-amber-50 text-amber-800 rounded-xl text-[11px] font-semibold"
                >
                    Persiapan & Cleaning
                </a>
            @endif
        </nav>

        <div class="p-4 border-t shrink-0 flex justify-between gap-3 items-center bg-slate-50">
            <div class="min-w-0">
                <p class="text-xs font-bold truncate">
                    {{ $user->name }}
                </p>

                <p class="text-[10px] text-sage-700 mt-1">
                    {{ $user->isSetupAdmin()
                        ? 'Super Admin Testing'
                        : config('cms.roles.'.$user->role, $user->role) }}
                </p>
            </div>

            <form action="{{ route('logout') }}" method="POST">
                @csrf

                <button
                    type="submit"
                    aria-label="Keluar"
                    title="Keluar"
                    class="p-2 text-slate-400 hover:text-rose-600"
                >
                    <i data-lucide="log-out" class="w-4 h-4"></i>
                </button>
            </form>
        </div>
    </aside>
@endif

<div class="flex-1 flex flex-col min-h-screen min-w-0 {{ $showSidebar ? 'lg:ml-64' : '' }}">
    @if($showSidebar)
        <button
            id="cms-open-sidebar"
            type="button"
            aria-controls="cms-sidebar"
            aria-expanded="false"
            class="lg:hidden text-left p-4 text-xs font-bold bg-white border-b"
        >
            ☰ Menu
        </button>
    @endif

    <main class="flex-1 p-4 sm:p-8 min-w-0">
        @yield('content')
    </main>

    <footer class="bg-white border-t border-slate-200 py-4 px-4 sm:px-8 text-[11px] text-slate-400 flex flex-wrap justify-between gap-3">
        <span>
            © {{ date('Y') }} Fakultas Psikologi — Case Management System
        </span>

        <span>Internal</span>
    </footer>
</div>

@include('cms.global-ui')
</body>
</html>