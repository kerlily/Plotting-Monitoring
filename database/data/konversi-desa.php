<?php
// Sekali pakai: ubah desa.ts (versi Zite) jadi desa.csv
$src = __DIR__ . '/desa.ts';
$dst = __DIR__ . '/desa.csv';

$s = file_get_contents($src) or exit("desa.ts tidak ditemukan\n");
$json = rtrim(substr($s, strpos($s, '= ') + 2), " ;\r\n");
$data = json_decode($json, true) or exit("Format desa.ts tidak terbaca\n");

$f = fopen($dst, 'w');
fputcsv($f, ['kode', 'kecamatan', 'nama'], ',', '"', '');
foreach ($data as [$kode, $kec, $nama]) {
    fputcsv($f, [$kode, $kec, $nama], ',', '"', '');
}
fclose($f);

echo count($data) . " desa ditulis ke desa.csv\n";
