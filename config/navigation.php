<?php

return [
    'Referensi' => [
        [
            'code' => 'A',
            'permission' => 'catalog',
            'route' => 'student.catalog',
            'icon' => 'compass',
            'label' => 'Katalog Dokumen',
            'controls' => ['catalog', 'read', 'read_all'],
        ],
        [
            'code' => 'B',
            'permission' => 'bookmarks',
            'route' => 'student.bookmarks',
            'icon' => 'bookmark',
            'label' => 'Simpanan Saya',
            'controls' => ['bookmarks'],
        ],
    ],

    'Laporan' => [
        [
            'code' => 'C',
            'permission' => 'upload',
            'route' => 'lecturer.upload',
            'icon' => 'upload-cloud',
            'label' => 'Upload Laporan',
            'controls' => ['upload', 'upload_direct'],
        ],
        [
            'code' => 'D',
            'permission' => 'upload',
            'route' => 'reports.mine',
            'icon' => 'files',
            'label' => 'Laporan Saya',
            'controls' => [],
            'follows' => 'C',
        ],
        [
            'code' => 'E',
            'permission' => 'review_uploads',
            'route' => 'reports.reviews',
            'icon' => 'clipboard-check',
            'label' => 'Review Upload',
            'controls' => ['review_uploads'],
        ],
        [
            'code' => 'F',
            'permission' => 'manage_documents',
            'route' => 'reports.manage',
            'icon' => 'file-pen-line',
            'label' => 'Kelola Laporan',
            'controls' => ['manage_documents'],
        ],
        [
            'code' => 'G',
            'permission' => 'manage_categories',
            'route' => 'lecturer.categories',
            'icon' => 'folder-tree',
            'label' => 'Kelola Kategori',
            'controls' => ['manage_categories'],
        ],
    ],

    'Persetujuan & Akses' => [
        [
            'code' => 'H',
            'permission' => 'request_access',
            'route' => 'student.requests',
            'icon' => 'file-question',
            'label' => 'Permohonan Akses',
            'controls' => ['request_access'],
        ],
        [
            'code' => 'I',
            'permission' => 'approve_access',
            'route' => 'lecturer.requests',
            'icon' => 'check-square',
            'label' => 'Persetujuan Akses',
            'controls' => ['approve_access'],
        ],
        [
            'code' => 'J',
            'permission' => 'grant_access',
            'route' => 'access.grant.create',
            'icon' => 'key-round',
            'label' => 'Berikan Akses',
            'controls' => ['grant_access'],
        ],
    ],

    'Administrasi' => [
        [
            'code' => 'K',
            'permission' => 'dashboard',
            'route' => 'admin.dashboard',
            'icon' => 'layout-dashboard',
            'label' => 'Dashboard',
            'controls' => ['dashboard'],
        ],
        [
            'code' => 'L',
            'permission' => 'manage_users',
            'route' => 'admin.users',
            'icon' => 'users',
            'label' => 'Kelola Pengguna',
            'controls' => ['manage_users'],
        ],
        [
            'code' => 'M',
            'permission' => 'manage_permissions',
            'route' => 'permissions.index',
            'icon' => 'shield-check',
            'label' => 'Hak Akses',
            'controls' => ['manage_permissions'],
        ],
        [
            'code' => 'N',
            'permission' => 'activity_logs',
            'route' => 'admin.logs',
            'icon' => 'history',
            'label' => 'Log Aktivitas',
            'controls' => ['activity_logs'],
        ],
    ],
];