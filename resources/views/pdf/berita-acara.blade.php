<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
    @page { size: A4; margin: 8mm; }
    body { font-family: "Times New Roman", serif; font-size: 11pt; color: #000; margin: 0; }
    table { border-collapse: collapse; }
    .frame { height: 250mm; position: relative; }
    .top { border-bottom: 1px solid #000; padding: 6px 10px; font-size: 10pt; }
    .top table { width: 100%; }
    .kop { width: 100%; border-bottom: 1px solid #000000; }
    .kop td { padding: 8px 14px; vertical-align: middle; }
    .kop .t { text-align: center; font-size: 13pt; line-height: 1.25; }
    .kop .a { font-size: 8pt; margin-top: 4px; }
    h1 { text-align: center; font-size: 13pt; font-weight: normal; margin: 10px 0 6px; }
    .data { margin: 0 auto; }
    .data td { padding: 1px 6px; vertical-align: top; }
    .peta { position: relative; width: 120mm; height: 120mm; margin: 8px auto 0; border: 1px solid #000; }
    .peta .isi { position: absolute; left: 1mm; top: 1mm; width: 118mm; height: 118mm; text-align: center; }
    .cap { display: inline-block; border: 3px double; padding: 4px 12px; margin-left: 20px;
       font-family: Helvetica, Arial, sans-serif; font-weight: bold; font-size: 26pt; background: #fff; }
    .cap.v { color: #1d4ed8; border-color: #1d4ed8; }
    .cap.p { color: #dc2626; border-color: #dc2626; font-size: 20pt; }
    .validasi { text-align: center; margin-top: 6px; }
    .ttd { position: absolute; bottom: 40px; left: 0; width: 100%; font-family: Helvetica, Arial, sans-serif; font-size: 10pt; }
    .ttd td { width: 50%; text-align: center; vertical-align: top; padding: 0 24px; }
    .ruang { height: 55px; }
    .garis { border-top: 1px solid #000; width: 80%; margin: 2px auto 0; padding-top: 2px; }
    .draf { position: absolute; top: 120mm; left: 40mm; font-family: Helvetica, sans-serif; font-size: 96pt;
        color: #d4d4d4; transform: rotate(-30deg); }

</style>
</head>
<body>
<div class="frame">
     @if ($draf)<div class="draf">DRAF</div>@endif

    <div class="top">
        <table><tr>
            <td>Dasar Pelaksanaan : Surat Kepala Kantor Wilayah BPN Propinsi Jawa Tengah<br>
                Nomor : 1977.1/5-33.200/X/2014<br>Tanggal : 24-10-2014</td>
            <td style="text-align:right;vertical-align:bottom">Nomor Berkas Plotting : <b>{{ $p->nomor_berkas }}</b></td>
        </tr></table>
    </div>

    <table class="kop"><tr>
        <td style="width:70px"><img src="{{ $logo }}" style="width:64px;height:64px"></td>
        <td class="t">
            KEMENTERIAN AGRARIA DAN TATA RUANG/<br>BADAN PERTANAHAN NASIONAL<br>
            KANTOR PERTANAHAN KABUPATEN BATANG<br>PROVINSI JAWA TENGAH
            <div class="a">Jalan Dr. Sutomo Nomor 20 Batang 51215 Telepon/Fax (0285) 391357 www.kab-batang.bpn.go.id</div>
        </td>
        <td style="width:70px"></td>
    </tr></table>

    <h1>BERITA ACARA PLOTTING DAN VALIDASI BIDANG TANAH</h1>

        <table class="data">
        <tr>
            <td>Nama Pemohon</td>
            <td>:</td>
            <td>{{ $p->nama_pemohon }}</td>
            <td rowspan="3" style="vertical-align: middle;"> <!-- rowspan 3 agar tingginya mencakup 3 baris -->
                @if ($p->hasil_validasi === 'Penataan Batas')
                    <span class="cap p">PENATAAN BATAS</span>
                @else
                    <span class="cap v">VALID</span>
                @endif
            </td>
        </tr>
        <tr><td>Nama Kuasa</td><td>:</td><td>{{ $p->nama_kuasa }}</td></tr>
        <tr><td>Nomor Hak</td><td>:</td><td>{{ $p->jenis_hak }} No. {{ $p->nomor_hak }}</td></tr>
        <tr><td>Kecamatan</td><td>:</td><td>{{ $judulKec }}</td></tr>
        <tr><td>Desa/Kelurahan</td><td>:</td><td>{{ $judulDesa }}</td></tr>
        <tr><td>{{ $p->jenis_nib }}</td><td>:</td><td>{{ $p->nib }}</td></tr>
        <tr><td>Koordinat</td><td>:</td><td>X = {{ $p->koordinat_x }} &nbsp;&nbsp; Y = {{ $p->koordinat_y }}</td></tr>
    </table>

    <div class="peta">
        <div class="isi">
            <img src="{{ $gambar['src'] }}" style="width:{{ $gambar['w'] }}mm;height:{{ $gambar['h'] }}mm;margin-top:{{ $gambar['top'] }}mm">
        </div>
    </div>

    <div class="validasi">Hasil Validasi : <b>{{ $p->hasil_validasi }}</b></div>
    @if ($p->hasil_validasi === 'Penataan Batas' && $p->deskripsi_hasil)
    <div class="validasi" style="margin-top:2px;padding:0 20mm;font-size:10pt">{{ $p->deskripsi_hasil }}</div>
    @endif
    <table class="ttd"><tr>
        <td><br><br><br><b>Petugas Pemetaan (Plotting)</b>
            <div class="ruang"></div>
            <b>{{ $p->petugas?->name }}</b>
            <div class="garis">NIP. {{ $p->petugas?->nip }}</div>
        </td>
        <td>Batang, {{ $tanggal }}<br>MENGETAHUI<br>
            a.n. Kepala Seksi {{ $p->wilayah->nama }}<br>Koordinator Pengukuran dan Pemetaan {{ $p->wilayah->nama }}
            <div class="ruang"></div>
            <b>{{ $koordinator?->name ?? '..............................' }}</b>
            <div class="garis">NIP. {{ $koordinator?->nip }}</div>
        </td>
    </tr></table>
</div>
</body>
</html>
