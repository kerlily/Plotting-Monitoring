@extends('layouts.publik')
@section('judul', 'Lacak Berkas')

@section('konten')
<style>
    .langkah { display:grid; gap:6px; list-style:none; margin:16px 0; padding:0; text-align:center }
    .langkah .bul { width:36px; height:36px; margin:0 auto; border-radius:50%; background:#f1f5f9; color:var(--abu); font-weight:700; display:flex; align-items:center; justify-content:center }
    .langkah .aktif .bul { background:var(--biru); color:#fff }
    .langkah .batas .bul { background:var(--kuning); color:#fff }
    .langkah .tolak .bul { background:var(--merah); color:#fff }
    .langkah p { margin:4px 0 0; font-size:12px; color:var(--abu) }
    .langkah .aktif p { color:var(--teks); font-weight:600 }
    .langkah .batas p { color:var(--kuning) }
    .langkah .tolak p { color:var(--merah) }
    .riwayat { list-style:none; margin:0; padding:0 0 0 14px; border-left:2px solid var(--garis); display:grid; gap:10px }
    .kotak { border:1px solid var(--biru-garis); background:var(--biru-muda); border-radius:12px; padding:14px; margin:12px 0; font-size:14px }
    .kotak p { margin:8px 0 0 }
    .kotak.kuning { border-color:var(--kuning-garis); background:var(--kuning-muda) }
    .kotak.kuning > b { color:var(--kuning) }
    .kotak.merah { border:2px solid var(--merah); background:var(--merah-muda) }
    .kotak.merah > b { color:var(--merah); font-size:16px }
    .alasan { background:#fff; border-radius:8px; padding:10px 12px; border-left:4px solid currentColor }
    .kotak.merah .alasan { color:var(--merah) }
    .kotak.kuning .alasan { color:var(--kuning) }
    .alasan span { display:block; font-size:11px; text-transform:uppercase; letter-spacing:.05em; opacity:.8 }
    .alasan div { color:var(--teks); margin-top:2px; white-space:pre-line }
</style>

<form method="POST" action="{{ route('lacak.cari') }}" class="kartu" novalidate>
    @csrf
    <div class="hp" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
    <h2>Lacak Berkas Permohonan</h2>

    @if ($errors->any())
        <div class="alert">{{ $errors->first('umum') ?: $errors->first() }}</div>
    @endif

    <div class="grid dua">
        <div>
            <label for="nomor_berkas">Nomor Berkas</label>
            <input id="nomor_berkas" name="nomor_berkas" value="{{ old('nomor_berkas', $nomor) }}" placeholder="PLOT/00001/2026" maxlength="30" autocomplete="off" style="text-transform:uppercase">
        </div>
        <div>
            <label for="kode">4 digit terakhir nomor WA</label>
            <input id="kode" name="kode" inputmode="numeric" maxlength="4" placeholder="7890" autocomplete="off">
        </div>
    </div>
    <p class="bantu">Nomor WA yang Anda isi saat mengajukan permohonan. Data hanya tampil kalau keduanya cocok.</p>
    <button type="submit" class="tombol" style="margin-top:12px">Lacak</button>
</form>

@if ($p)
@php
    $urutan = $akhir === 'tolak' ? [0, 1, 3] : [0, 1, 2, 3];   // ditolak tidak melewati pemeriksaan koordinator
    $langkah = \App\Support\StatusPublik::LANGKAH;
@endphp
<section class="kartu">
    <p class="bantu" style="margin:0">Nomor Berkas</p>
    <p style="margin:0;font:700 18px ui-monospace,Consolas,monospace">{{ $p->nomor_berkas }}</p>
    <p style="margin:6px 0 0;font-size:14px">{{ $p->jenis_hak }} No. {{ $p->nomor_hak }} · {{ $p->keperluan }}</p>
    <p class="bantu" style="margin:2px 0 0">{{ $lokasi }}</p>

    <ol class="langkah" style="grid-template-columns:repeat({{ count($urutan) }},1fr)">
        @foreach ($urutan as $i)
            @php
                $kelas = $i <= $sekarang ? 'aktif' : '';
                if ($i === 3 && in_array($akhir, ['batas', 'tolak'], true)) { $kelas = $akhir; }
                $ikon = match (true) {
                    $i === 3 && $akhir === 'tolak' => '✕',
                    $i === 3 && $akhir === 'batas' => '!',
                    $i < $sekarang || $sekarang === 3 => '✓',
                    default => $i + 1,
                };
                $nama = $i === 3 && $akhir === 'tolak' ? 'Ditolak' : $langkah[$i][0];
            @endphp
            <li class="{{ $kelas }}">
                <div class="bul">{{ $ikon }}</div>
                <p>{{ $nama }}</p>
            </li>
        @endforeach
    </ol>

    @if ($akhir === 'tolak')
        <div class="kotak merah">
            <b>✕ Berkas ditolak</b>
            @if ($deskripsi)
                <p class="alasan"><span>Alasan dari petugas</span><div>{{ $deskripsi }}</div></p>
            @endif
            <p>{{ $pesanSelesai }}</p>
            <div class="bantu">Jam layanan: {{ $jadwal }}.</div>
        </div>
    @elseif ($akhir === 'batas')
        <div class="kotak kuning">
            <b>! Berkas selesai dengan penataan batas</b>
            @if ($deskripsi)
                <p class="alasan"><span>Keterangan dari petugas</span><div>{{ $deskripsi }}</div></p>
            @endif
            <p>{{ $pesanSelesai }}</p>
            <div class="bantu">Jam layanan: {{ $jadwal }}.</div>
        </div>
    @elseif ($akhir)
        <div class="kotak">
            <b>Berkas selesai.</b> {{ $pesanSelesai }}
            <div class="bantu">Jam layanan: {{ $jadwal }}.</div>
        </div>
    @else
        <p style="margin:0 0 12px;font-size:14px">Status saat ini: <b>{{ $langkah[$sekarang][1] }}</b></p>
    @endif

    <h2 style="margin-top:16px">Riwayat</h2>
    <ul class="riwayat">
        @foreach ($linimasa as $t)
            <li>
                <b>{{ $t['keterangan'] }}</b>
                <div class="bantu" style="margin:0">{{ $t['waktu']->translatedFormat('j F Y, H:i') }} WIB</div>
            </li>
        @endforeach
    </ul>
</section>
@endif

<script>
    document.getElementById('kode').addEventListener('input', e => { e.target.value = e.target.value.replace(/\D/g, ''); });
</script>
@endsection
