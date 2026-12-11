@extends('layouts.publik')
@section('judul', 'Penerimaan Tutup')

@section('konten')
<section class="kartu" style="text-align:center">
    <h2>Penerimaan berkas sedang tutup</h2>
    <p>{{ $alasan }}</p>
    @if ($buka)
        <p>Dibuka kembali: <b>{{ $buka->translatedFormat('l, j F Y') }}, pukul {{ $buka->format('H:i') }} WIB</b></p>
    @endif
    <p class="bantu">Jadwal penerimaan: {{ $jadwal }}.</p>
    @include('publik._jam')
    <p style="margin-top:12px"><a href="{{ route('lacak') }}">Lacak berkas Anda</a> (bisa dilakukan kapan saja)</p>
</section>
@endsection
