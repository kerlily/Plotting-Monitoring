<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
    @page { size: A4; margin: 12mm 18mm; }
    body { font-family: "Times New Roman", serif; font-size: 11pt; color: #000; margin: 0; line-height: 1.15; }
    table { border-collapse: collapse; width: 100%; }
    td { vertical-align: top; padding: 1px 2px; }
    .kop { border-bottom: 3px double #000; margin-bottom: 8px; }
    .kop td { vertical-align: middle; text-align: center; padding-bottom: 6px; }
    .kop .t { font-size: 13pt; font-weight: bold; }
    .kop .a { font-size: 9pt; }
    .judul { text-align: center; font-weight: bold; text-decoration: underline; font-size: 13pt; }
    .nomor { text-align: center; margin-bottom: 8px; }
    .petugas { margin: 4px 0 6px 18px; width: 96%; }
    .petugas th, .petugas td { border: 1px solid #000; padding: 3px 5px; }
    .petugas th { font-weight: bold; text-align: center; }
    .petugas td { height: 28px; }
    .isi { margin-left: 18px; width: 96%; }
    .no { width: 18px; }
    .label { width: 130px; }
    .titik { width: 10px; }
    .ttd { margin-top: 14px; page-break-inside: avoid; }
    .ttd td { width: 50%; }
    .kanan { text-align: center; }
    .keluar { border-bottom: 1px solid #000; width: 80%; margin: 0 auto; padding-bottom: 4px; }
    .ruang { height: 80px; }
    .batal { position: absolute; top: 110mm; left: 5mm; font-family: Helvetica, sans-serif; font-size: 72pt;
        color: #d4d4d4; transform: rotate(-30deg); }
</style>
</head>
<body>
@if ($s->status === 'DIBATALKAN')<div class="batal">DIBATALKAN</div>@endif

<table class="kop"><tr>
    <td style="width:75px"><img src="{{ $logo }}" style="width:68px;height:66px"></td>
    <td>
        <div class="t">KEMENTERIAN AGRARIA DAN TATA RUANG/<br>BADAN PERTANAHAN NASIONAL<br>KANTOR PERTANAHAN KABUPATEN BATANG</div>
        <div class="a">JL. DR. SUTOMO NO. 20, BATANG - Telp. (0285)391357</div>
    </td>
    <td style="width:75px"></td>
</tr></table>

<div class="judul">SURAT TUGAS PENGUKURAN</div>
<div class="nomor">Nomor : {{ $s->nomor }}</div>

<div>Dengan ini Kepala Kantor menugaskan kepada:</div>
<table><tr><td class="no">1.</td><td>a. Petugas Ukur :</td></tr></table>

<table class="petugas">
    <tr><th style="width:26px">No.</th><th>Nama / NIP</th><th style="width:130px">Pangkat / Golongan</th><th style="width:130px">Jabatan</th></tr>
    @php
        $baris = [
            [$s->koordinator_nama, $s->koordinator_nip, $s->koordinator_pangkat, 'Koordinator'],
            [$s->asisten_nama, $s->asisten_nip, $s->asisten_pangkat, 'Asisten Surveyor Kadaster'],
        ];
        $pembantu = array_values($s->pembantu);
        foreach ([0, 1] as $i) {
            $p = $pembantu[$i] ?? [];
            $baris[] = [$p['nama'] ?? '', $p['nip'] ?? '', $p['pangkat'] ?? '', 'Pembantu Ukur'];
        }
    @endphp
    @foreach ($baris as $i => [$nama, $nip, $pangkat, $jabatan])
        <tr>
            <td style="text-align:center">{{ $i + 1 }}</td>
            <td>{{ $nama }}@if ($nip)<br>NIP. {{ $nip }}@endif</td>
            <td style="text-align:center">{{ $pangkat }}</td>
            <td>{{ $jabatan }}</td>
        </tr>
    @endforeach
</table>

<table class="isi"><tr><td>b. Dengan tugas untuk melaksanakan {{ $s->jenis_tugas }}</td></tr></table>

<table><tr><td class="no">2.</td><td>Lokasi dan Volume Kegiatan:</td></tr></table>
<table class="isi">
    <tr><td class="label">a. Desa</td><td class="titik">:</td><td>{{ $desa }}</td></tr>
    <tr><td class="label">b. Kecamatan</td><td class="titik">:</td><td>{{ $kecamatan }}</td></tr>
    <tr><td class="label">c. Volume</td><td class="titik">:</td><td>{{ number_format($s->volume, 0, ',', '.') }} m<sup>2</sup></td></tr>
</table>

<table><tr><td class="no">3.</td><td>Waktu:</td></tr></table>
<table class="isi">
    <tr><td class="label">a. Mulai Tanggal</td><td class="titik">:</td><td>{{ $s->tanggal_mulai->translatedFormat('j F Y') }}</td></tr>
    <tr><td class="label">b. Sampai Tanggal</td><td class="titik">:</td><td>{{ $s->tanggal_selesai?->translatedFormat('j F Y') }}</td></tr>
</table>

<table><tr><td class="no">4.</td><td>Biaya dibebankan pada:</td></tr></table>
<table class="isi">
    @foreach (array_values($s->biaya) as $i => $b)
        <tr><td class="label">{{ chr(97 + $i) }}. DI {{ $b['di'] }}</td><td class="titik">:</td><td>{{ $b['nomor'] }}/{{ $b['tahun'] }}</td></tr>
    @endforeach
</table>

<table><tr><td class="no">5.</td><td>Hasil Pelaksanaan Tugas supaya dilaporkan.</td></tr></table>

<p style="text-align:justify">Demikian Surat Tugas ini dibuat untuk dilaksanakan dengan penuh tanggung jawab dan dipergunakan sebagaimana mestinya.</p>

<table class="ttd">
    <tr>
        <td>Bahwa benar Petugas Ukur telah datang<br>ke lokasi<br>Pada Tanggal</td>
        <td class="kanan">
            <div class="keluar">Dikeluarkan di : BATANG<br>Pada Tanggal : {{ $s->tanggal_mulai->translatedFormat('j F Y') }}</div>
        </td>
    </tr>
    <tr>
        <td><br>
            <div class="ruang" style="height:98px"></div>
            Mengetahui<br>
            Nama Pemohon: {{ mb_strtoupper($s->nama_pemohon) }}
        </td>
        <td class="kanan">Atas Nama Kepala Kantor Pertanahan<br>Kantor Pertanahan Kabupaten Batang<br>Kepala Seksi {{ $seksi }}
            <div class="ruang"></div>
            <b><u>{{ $kasiNama ?? '..............................' }}</u></b><br>NIP : {{ $kasiNip }}
        </td>
    </tr>
</table>
</body>
</html>
