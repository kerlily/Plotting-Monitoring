@extends('layouts.publik')

@section('konten')
<div class="kartu" style="padding:12px 16px;font-size:14px">
    Jadwal penerimaan berkas: <b>{{ $jadwal }}</b>.
    @include('publik._jam')
</div>
@if ($errors->any())
    <div class="alert">
        {{ $errors->first('umum') ?: 'Periksa kembali isian yang ditandai.' }}
        @if (! $errors->has('umum')) Berkas yang sudah dipilih perlu dipilih ulang. @endif
    </div>
@endif

<form method="POST" action="{{ route('formulir.store') }}" enctype="multipart/form-data" id="form" novalidate>
    @csrf
    <div class="hp" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>

    <section class="kartu">
        <h2>Data Pemohon</h2>
        <div class="grid dua">
            <div>
                <label for="nama_pemohon">Nama Pemohon</label>
                <input id="nama_pemohon" name="nama_pemohon" value="{{ old('nama_pemohon') }}" maxlength="200">
                @error('nama_pemohon')<p class="err">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="nama_kuasa">Nama Kuasa</label>
                <input id="nama_kuasa" name="nama_kuasa" value="{{ old('nama_kuasa') }}" maxlength="200">
                @error('nama_kuasa')<p class="err">{{ $message }}</p>@enderror
            </div>
            <div class="penuh">
                <label for="nomor_wa">Nomor WhatsApp</label>
                <div class="wa"><span>+62</span><input id="nomor_wa" name="nomor_wa" inputmode="tel" maxlength="12" placeholder="81234567890" value="{{ old('nomor_wa') }}"></div>
                <p class="bantu">Tanpa angka 0 di depan. 4 digit terakhir nomor ini dipakai untuk melacak berkas.</p>
                @error('nomor_wa')<p class="err">{{ $message }}</p>@enderror
            </div>
        </div>
    </section>

    <section class="kartu">
        <h2>Lokasi Tanah</h2>
        <div class="grid dua">
            <div class="penuh">
                <label for="wilayah_id">Wilayah</label>
                <select id="wilayah_id" name="wilayah_id">
                    <option value="">Pilih wilayah</option>
                    @foreach ($wilayah as $w)
                        @php $penuh = $w['terisi'] >= $w['kuota']; @endphp
                        <option value="{{ $w['id'] }}" @selected(old('wilayah_id') == $w['id']) @disabled($penuh)>
                            {{ $w['nama'] }}: {{ collect($w['kecamatan'])->pluck('nama')->join(', ') }}
                            ({{ $penuh ? 'kuota hari ini penuh' : 'sisa ' . ($w['kuota'] - $w['terisi']) . ' slot hari ini' }})
                        </option>
                    @endforeach
                </select>
                @error('wilayah_id')<p class="err">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="kecamatan_id">Kecamatan</label>
                <select id="kecamatan_id" name="kecamatan_id" disabled></select>
                @error('kecamatan_id')<p class="err">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="desa_id">Desa/Kelurahan</label>
                <select id="desa_id" name="desa_id" disabled></select>
                @error('desa_id')<p class="err">{{ $message }}</p>@enderror
            </div>
        </div>
    </section>

    <section class="kartu">
        <h2>Data Hak &amp; Surat Ukur</h2>
        <div class="grid dua">
            <div>
                <label for="jenis_hak">Jenis Hak</label>
                <select id="jenis_hak" name="jenis_hak">
                    <option value="">Pilih jenis hak</option>
                    @foreach (config('plotting.jenis_hak') as $j)
                        <option @selected(old('jenis_hak') === $j)>{{ $j }}</option>
                    @endforeach
                </select>
                @error('jenis_hak')<p class="err">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="nomor_hak">Nomor Hak (5 angka)</label>
                <input id="nomor_hak" name="nomor_hak" inputmode="numeric" maxlength="5" placeholder="00123" value="{{ old('nomor_hak') }}">
                @error('nomor_hak')<p class="err">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="nomor_su">Nomor SU (5 angka)</label>
                <input id="nomor_su" name="nomor_su" inputmode="numeric" maxlength="5" placeholder="00456" value="{{ old('nomor_su') }}">
                @error('nomor_su')<p class="err">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="tahun_su">Tahun SU</label>
                <input id="tahun_su" name="tahun_su" inputmode="numeric" maxlength="4" placeholder="{{ now()->year }}" value="{{ old('tahun_su') }}">
                @error('tahun_su')<p class="err">{{ $message }}</p>@enderror
            </div>
            <div class="penuh">
                <label for="keperluan">Keperluan</label>
                <select id="keperluan" name="keperluan">
                    <option value="">Pilih keperluan</option>
                    @foreach (config('plotting.keperluan') as $k)
                        <option @selected(old('keperluan') === $k)>{{ $k }}</option>
                    @endforeach
                </select>
                @error('keperluan')<p class="err">{{ $message }}</p>@enderror
            </div>
        </div>
    </section>

    @php $mb = intdiv(config('plotting.upload_max_kb'), 1024); @endphp
    <section class="kartu">
        <h2>Berkas</h2>
        <div class="grid dua">
            <div>
                <label for="file_su">Upload SU</label>
                <input type="file" id="file_su" name="file_su" accept=".{{ implode(',.', config('plotting.upload.su.ext')) }}">
                <p class="bantu">PDF/JPG/PNG, maks. {{ $mb }} MB</p>
                @error('file_su')<p class="err">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="file_koordinat">Upload Koordinat</label>
                <input type="file" id="file_koordinat" name="file_koordinat" accept=".{{ implode(',.', config('plotting.upload.koordinat.ext')) }}">
                <p class="bantu">{{ strtoupper(implode(', ', config('plotting.upload.koordinat.ext'))) }}, maks. {{ $mb }} MB</p>
                @error('file_koordinat')<p class="err">{{ $message }}</p>@enderror
            </div>
        </div>
    </section>

    <button type="submit" class="tombol" id="kirim">Kirim Permohonan</button>
</form>

<script>
(() => {
    const DATA = @json($wilayah);
    const MAX = {{ config('plotting.upload_max_kb') }} * 1024;
    const $ = id => document.getElementById(id);
    const w = $('wilayah_id'), k = $('kecamatan_id'), d = $('desa_id');

    const isi = (sel, items, ph, pilih) => {
        sel.length = 0;
        sel.add(new Option(ph, ''));
        items.forEach(i => sel.add(new Option(i.nama, i.id, false, String(i.id) === String(pilih))));
        sel.disabled = items.length === 0;
    };
    const daftarKec = () => (DATA.find(x => String(x.id) === w.value) || { kecamatan: [] }).kecamatan;
    const daftarDesa = () => (daftarKec().find(x => String(x.id) === k.value) || { desa: [] }).desa;

    w.addEventListener('change', () => {
        isi(k, daftarKec(), 'Pilih kecamatan');
        isi(d, [], 'Pilih kecamatan dulu');
    });
    k.addEventListener('change', () => isi(d, daftarDesa(), 'Pilih desa/kelurahan'));

    // pulihkan pilihan lama setelah gagal validasi
    isi(k, daftarKec(), w.value ? 'Pilih kecamatan' : 'Pilih wilayah dulu', @json(old('kecamatan_id')));
    isi(d, daftarDesa(), k.value ? 'Pilih desa/kelurahan' : 'Pilih kecamatan dulu', @json(old('desa_id')));

    ['nomor_wa', 'nomor_hak', 'nomor_su', 'tahun_su'].forEach(id =>
        $(id).addEventListener('input', e => { e.target.value = e.target.value.replace(/\D/g, ''); }));

    document.querySelectorAll('input[type=file]').forEach(f => f.addEventListener('change', () => {
        if (f.files[0] && f.files[0].size > MAX) {
            alert('Ukuran berkas maksimal {{ $mb }} MB.');
            f.value = '';
        }
    }));

    $('form').addEventListener('submit', () => {
        const b = $('kirim');
        b.disabled = true;
        b.textContent = 'Mengirim…';
    });
})();
</script>
@endsection
