<?php

return [
    'layanan' => [
        'hari' => [1, 2, 3, 4, 5],
        'buka' => '08:00',
        'tutup' => '14:00',
        'toleransi_menit' => 10,
        'abaikan' => (bool) env('PLOTTING_ABAIKAN_JAM', false),
    ],

    'upload_max_kb' => 2048,
    'auto_tugas' => (bool) env('PLOTTING_AUTO_TUGAS', true),

    'upload' => [
        'su' => [
            'ext' => ['pdf', 'jpg', 'jpeg', 'png'],
            'mime' => ['application/pdf', 'image/jpeg', 'image/png'],
        ],
        'koordinat' => [
            'ext' => ['pdf', 'jpg', 'jpeg', 'png', 'txt', 'csv', 'xls', 'xlsx', 'dxf', 'kml'],
            'mime' => [
                'application/pdf', 'image/jpeg', 'image/png',
                'text/plain', 'text/csv', 'application/csv',
                'application/vnd.ms-excel',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'image/vnd.dxf', 'application/dxf',
                'text/xml', 'application/xml', 'application/vnd.google-earth.kml+xml',
            ],
        ],
    ],

    'jenis_hak' => ['Hak Milik', 'Hak Guna Usaha', 'Hak Pakai', 'Hak Guna Bangunan', 'Hak Wakaf', 'Hak Pengelolaan'],
    'keperluan' => ['Jual Beli', 'Hibah', 'Waris', 'Pemecahan', 'Penggabungan', 'Roya', 'Hak Tanggungan', 'Lainnya'],

        // true = dibuatkan Berita Acara PDF (Step 6), false = hanya pemberitahuan
    'hasil_validasi' => [
        'Valid Tekstual dan Spasial' => true,
        'Penataan Batas' => true,
        'Tidak Dapat Diproses' => false,
    ],

    'lacak' => [
        // hasil Valid / Penataan Batas (ada Berita Acara)
        'pesan_selesai' => 'Berkas Anda telah selesai. Silakan datang ke Kantor Pertanahan Kabupaten Batang pada jam layanan dengan membawa nomor berkas ini untuk pengambilan hasil.',
        // hasil Tidak Dapat Diproses / Tumpang Tindih
        'pesan_selesai_tanpa_ba' => 'Pemeriksaan berkas Anda telah selesai. Silakan datang ke Kantor Pertanahan Kabupaten Batang pada jam layanan dengan membawa nomor berkas ini untuk mendapatkan keterangan hasilnya.',
        'pesan_tolak' => 'Mohon maaf, permohonan Anda tidak dapat diproses. Silakan datang ke Kantor Pertanahan Kabupaten Batang pada jam layanan dengan membawa nomor berkas ini untuk keterangan lebih lanjut.',
    ],
];
