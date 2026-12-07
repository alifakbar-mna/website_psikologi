<?php

return [
    'notify_email' => (bool) env('CMS_EMAIL_NOTIFICATIONS', true),

    'roles' => [
        'admin' => 'ADMIN',
        'dosen' => 'DOSEN',
        'asdos' => 'ASDOS',
        'mahasiswa' => 'MAHASISWA',
        'laboran' => 'LABORAN',
    ],

    'permissions' => [
        'catalog' => 'Lihat katalog',
        'read' => 'Baca laporan',
        'read_all' => 'Baca tanpa izin sementara',
        'request_access' => 'Ajukan akses',
        'upload' => 'Upload laporan (dengan izin sementara)',
        'upload_direct' => 'Upload tanpa izin sementara dan langsung diterima',
        'bookmarks' => 'Simpanan dan like',
        'review_uploads' => 'Review upload',
        'manage_documents' => 'Kelola laporan',
        'manage_categories' => 'Kelola kategori',
        'approve_access' => 'Persetujuan akses',
        'grant_access' => 'Berikan akses sementara',
        'manage_users' => 'Kelola pengguna dan import',
        'manage_permissions' => 'Kelola hak akses',
        'dashboard' => 'Dashboard',
        'activity_logs' => 'Log aktivitas',
    ],

    'permission_descriptions' => [
        'catalog' =>
            'Melihat kartu dan metadata laporan yang sudah diterima dan terbuka.',

        'read' =>
            'Membaca PDF dengan izin sementara yang masih berlaku.',

        'read_all' =>
            'Membaca laporan terbit tanpa izin sementara. Baca laporan juga harus aktif.',

        'request_access' =>
            'Mengajukan izin baca atau upload kepada pengelola.',

        'upload' =>
            'Mengunggah laporan ketika izin upload sementara aktif.',

        'upload_direct' =>
            'Upload tanpa izin sementara dan langsung diterima. Upload laporan juga harus aktif.',

        'bookmarks' =>
            'Melihat Simpanan Saya, menyimpan, dan menyukai laporan yang boleh dibaca.',

        'review_uploads' =>
            'Membuka PDF untuk pemeriksaan dan memberi keputusan serta catatan review.',

        'manage_documents' =>
            'Mengedit metadata/visibilitas serta membuka PDF untuk pengelolaan laporan.',

        'manage_categories' =>
            'Menambah, mengedit, menyembunyikan, dan mengarsipkan kategori.',

        'approve_access' =>
            'Menyetujui atau menolak permohonan baca dan upload.',

        'grant_access' =>
            'Memberikan izin sementara kepada akun, angkatan, atau seluruh mahasiswa.',

        'manage_users' =>
            'Mengelola anggota dan impor Excel. Pengelolaan role selain mahasiswa/ASDOS memerlukan Kelola Hak Akses.',

        'manage_permissions' =>
            'Mengatur izin seluruh role serta menambah, mengarsipkan, dan memulihkan role.',

        'dashboard' =>
            'Melihat statistik, tren, dan rincian aktivitas pengguna pada dashboard.',

        'activity_logs' =>
            'Melihat catatan aktivitas sistem dan penggunanya.',
    ],

    'defaults' => [
        'admin' => [
            '*',
        ],

        'dosen' => [
            'catalog',
            'read',
            'read_all',
            'request_access',
            'upload',
            'upload_direct',
            'bookmarks',
            'manage_categories',
            'approve_access',
        ],

        'asdos' => [
            'catalog',
            'read',
            'request_access',
            'upload',
            'bookmarks',
        ],

        'mahasiswa' => [
            'catalog',
            'read',
            'request_access',
            'upload',
            'bookmarks',
        ],
    ],
];