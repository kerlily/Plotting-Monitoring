@extends('layouts.publik')
@section('judul', 'Lacak Berkas')

@section('konten')
<style>
    .langkah { display:grid; grid-template-columns:repeat(4,1fr); gap:6px; list-style:none; margin:16px 0; padding:0; text-align:center }
    .langkah .bul { width:32px; height:32px; margin:0 auto; border-radius:50%; background:#eef0ec; color:var(--abu); font-weight:700; display:flex; align-items:center; justify-content:center }
    .langkah .aktif .bul { background:var(--hijau); color:#fff }
    .langkah p { margin:4px 0 0; font-size:12px; color:var(--abu) }
    .langkah .aktif p { color:var(--teks); font-weight:600 }
    .riwayat { list-style:none; margin:0; padding:0 0 0 14px; border-left:2px solid var(--garis); display:grid; gap:10px }
    .selesai { background:#eef4ef; border:1px solid #b9d3c1; border-radius:6px; padding:12px; margin:12px 0; font-size:14px }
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
<section class="kartu">
    <p class="bantu" style="margin:0">Nomor Berkas</p>
    <p style="margin:0;font:700 18px ui-monospace,Consolas,monospace">{{ $p->nomor_berkas }}</p>
    <p style="margin:6px 0 0;font-size:14px">{{ $p->jenis_hak }} No. {{ $p->nomor_hak }} · {{ $p->keperluan }}</p>
    <p class="bantu" style="margin:2px 0 0">{{ $lokasi }}</p>

    <ol class="langkah">
        @foreach (\App\Support\StatusPublik::LANGKAH as $i => $l)
            <li class="{{ $i <= $sekarang ? 'aktif' : '' }}">
                <div class="bul">{{ $i < $sekarang || $sekarang === 3 ? '✓' : $i + 1 }}</div>
                <p>{{ $l[0] }}</p>
            </li>
        @endforeach
    </ol>

    @if ($sekarang === 3)
        <div class="selesai">
            <b>Berkas selesai.</b> {{ $pesanSelesai }}
            <div class="bantu">Jam layanan: {{ $jadwal }}.</div>
        </div>
    @else
        <p style="margin:0 0 12px;font-size:14px">Status saat ini: <b>{{ \App\Support\StatusPublik::LANGKAH[$sekarang][1] }}</b></p>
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
