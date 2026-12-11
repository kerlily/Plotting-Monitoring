@extends('layouts.publik')
@section('judul', 'Penerimaan Tutup')

@section('konten')
<section class="kartu" style="text-align:center">
    <h2>Penerimaan berkas sedang tutup</h2>
    <p>{{ $alasan }}</p>
    <p class="bantu">Jadwal: Senin – Jumat, {{ config('plotting.layanan.buka') }} – {{ config('plotting.layanan.tutup') }} WIB, kecuali hari libur.</p>
</section>
@endsection
