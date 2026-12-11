@extends('layouts.publik')
@section('judul', 'Permohonan Terkirim')

@section('konten')
<section class="kartu" style="text-align:center">
    <h2>Permohonan terkirim</h2>
    <p>Nomor berkas permohonan Anda:</p>
    <p class="nomor">{{ $nomor }}</p>
    <p>Simpan nomor ini. Pemberitahuan hasil akan dikirim melalui WhatsApp.</p>
    <a href="{{ route('formulir') }}" class="tombol" style="margin-top:16px">Ajukan permohonan lain</a>
</section>
@endsection
