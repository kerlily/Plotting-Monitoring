@extends('layouts.publik')
@section('judul', 'Permohonan Terkirim')

@section('konten')
<section class="kartu" style="text-align:center">
    <h2>Permohonan terkirim</h2>
    <p>Nomor berkas permohonan Anda:</p>
    <p class="nomor">{{ $nomor }}</p>
    <p>Simpan nomor ini. Untuk melacak berkas, gunakan nomor berkas dan <b>4 digit terakhir nomor WA</b> yang Anda isi tadi. Setelah selesai, status di halaman lacak akan meminta Anda datang ke kantor.</p>
    <a href="{{ route('lacak', ['nomor' => $nomor]) }}" class="tombol" style="margin-top:16px">Lacak berkas ini</a>
    <p style="margin-top:12px"><a href="{{ route('formulir') }}">Ajukan permohonan lain</a></p>
    <a href="{{ route('formulir') }}" class="tombol" style="margin-top:16px">Ajukan permohonan lain</a>
</section>
@endsection
