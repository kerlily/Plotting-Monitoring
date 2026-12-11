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
        'Tidak Dapat Diproses (Koordinat Salah)' => false,
        'Tumpang Tindih' => false,
    ],

    'wa' => [
        'dengan_ba' => <<<'TXT'
Yth. Bapak/Ibu {nama},

Berkas permohonan plotting Anda telah *SELESAI* diproses.

Nomor berkas: {nomor_berkas}
Kecamatan: {kecamatan}
Desa/Kelurahan: {desa}
{jenis_hak} No. {nomor_hak}
Hasil: {hasil}

Silakan datang ke Kantor Pertanahan Kabupaten Batang untuk pengambilan hasil. Jam layanan: {jadwal}.

Terima kasih.
TXT,

        'tanpa_ba' => <<<'TXT'
Yth. Bapak/Ibu {nama},

Berkas permohonan plotting Anda telah diperiksa dan *TIDAK DAPAT DIPROSES*.

Nomor berkas: {nomor_berkas}
Kecamatan: {kecamatan}
Desa/Kelurahan: {desa}
{jenis_hak} No. {nomor_hak}
Hasil pemeriksaan: {hasil}

Silakan periksa kembali data Anda atau hubungi Kantor Pertanahan Kabupaten Batang untuk keterangan lebih lanjut. Jam layanan: {jadwal}.

Terima kasih.
TXT,
    ],
];
