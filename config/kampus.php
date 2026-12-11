<?php

return [
    'app_title' => env('KAMPUS_APP_TITLE', 'Layanan Online Akademik'),
    'app_tagline' => env('KAMPUS_APP_TAGLINE', 'Urus surat keterangan aktif kuliah, surat pengantar penelitian, legalisir, cuti, dan pindah prodi tanpa antre di loket. Pantau prosesnya, unduh surat ber-QR yang bisa diverifikasi siapa saja.'),
    'login_hint' => env('KAMPUS_LOGIN_HINT', 'Mahasiswa: email NIM@student… dengan kata sandi awal = NIM. Staf: email kampus Anda.'),
    'quick_accounts' => [
        'mahasiswa@kampus.test' => 'Mahasiswa', 'alumni@kampus.test' => 'Alumni', 'baak@kampus.test' => 'Petugas BAAK',
        'kaprodi.si@kampus.test' => 'Kaprodi SI', 'rektor@kampus.test' => 'Pimpinan', 'admin@kampus.test' => 'Admin',
    ],
    'developer' => [
        'name' => env('KAMPUS_DEVELOPER_NAME', 'Daman Sembiring'),
        'url' => env('KAMPUS_DEVELOPER_URL', 'https://github.com/damannsembiring23'),
    ],
    'support_contact' => env('KAMPUS_SUPPORT_CONTACT', 'Loket BAAK: (061) 456 7890'),
    'version' => env('KAMPUS_VERSION', '1.0.0'),
    'demo' => (bool) env('KAMPUS_DEMO', false),

    // Pejabat penanda tangan surat (dapat diubah di .env).
    'signer_title' => env('KAMPUS_SIGNER_TITLE', 'Kepala Biro Administrasi Akademik'),
    'signer_name' => env('KAMPUS_SIGNER_NAME', 'Dra. Rina Marpaung, M.Si.'),
    'signer_id' => env('KAMPUS_SIGNER_ID', 'NIP 19750312 200501 2 001'),
];
