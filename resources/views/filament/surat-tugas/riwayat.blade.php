@php
    $catatan = $surat->catatan()->with('user')->oldest('id')->get();
    $bolehUnduh = $surat->terlibat(auth()->user());

    $biru = '#1c5fa8'; $kuning = '#eab308'; $hijau = '#16a34a'; $merah = '#dc3545'; $abu = '#cbd5e1';

    $langkah = [[
        'judul' => 'Tugas diberikan', 'warna' => $biru, 'waktu' => $surat->ditugaskan_at ?? $surat->created_at,
        'ket' => 'Kepada ' . $surat->asisten_nama, 'isi' => null, 'c' => null,
    ]];

    foreach ($catatan->where('tipe', '!=', 'SELESAI') as $c) {
        $nama = $c->user?->name ?? '-';
        $ke = \App\Models\SuratTugas::TAHAP[$c->ke] ?? null;

        $langkah[] = [
            'judul' => ['PROGRES' => 'Progres', 'SERAH' => 'Selesai diukur', 'PERIKSA' => 'Diperiksa', 'REVISI' => 'Revisi', 'BALASAN' => 'Dibalas'][$c->tipe] ?? $c->tipe,
            'warna' => $c->tipe === 'REVISI' ? $kuning : $biru,
            'waktu' => $c->created_at,
            'ket' => $ke ? "{$nama} → {$ke}" : $nama,
            'isi' => $c->isi, 'c' => $c,
        ];
    }

    $langkah[] = match ($surat->status) {
        'SELESAI' => ['judul' => 'Selesai', 'warna' => $hijau, 'waktu' => $surat->selesai_at, 'ket' => 'Total ' . $surat->lamaHari() . ' hari', 'isi' => null, 'c' => null],
        'DIBATALKAN' => ['judul' => 'Dibatalkan', 'warna' => $merah, 'waktu' => $surat->updated_at, 'ket' => '', 'isi' => null, 'c' => null],
        default => ['judul' => 'Selesai', 'warna' => $abu, 'waktu' => null, 'ket' => 'Belum selesai', 'isi' => null, 'c' => null],
    };
@endphp

{{-- gaya ditulis langsung karena panel tidak memakai tema Tailwind sendiri --}}
<div style="display:flex;flex-direction:column;gap:1.25rem;min-width:0">
    @if ($surat->terlambat())
        <div style="background:#fee2e2;color:#991b1b;border:1px solid #dc2626;border-radius:.6rem;padding:.6rem .8rem;font-size:.85rem;font-weight:600">
            PENTING: tugas ini sudah {{ $surat->lamaHari() }} hari, melewati batas {{ \App\Models\SuratTugas::BATAS_HARI }} hari.
        </div>
    @endif

    <div style="display:flex;overflow-x:auto;padding:.25rem 0 .5rem">
        @foreach ($langkah as $i => $l)
            <div style="flex:1 0 7rem;text-align:center;position:relative">
                @if ($i > 0)
                    <div style="position:absolute;top:1.1rem;left:0;width:50%;height:4px;background:{{ $l['warna'] }}"></div>
                @endif
                @if (! $loop->last)
                    <div style="position:absolute;top:1.1rem;right:0;width:50%;height:4px;background:{{ $langkah[$i + 1]['warna'] }}"></div>
                @endif
                <div style="position:relative;margin:0 auto;width:2.5rem;height:2.5rem;border-radius:9999px;background:{{ $l['warna'] }};color:#fff;display:flex;align-items:center;justify-content:center;font-weight:600">{{ $i + 1 }}</div>
                <div style="margin-top:.4rem;font-size:.8rem;font-weight:600">{{ $l['judul'] }}</div>
                <div style="font-size:.7rem;opacity:.65">{{ $l['waktu']?->translatedFormat('j M H:i') }}</div>
            </div>
        @endforeach
    </div>

    <div style="display:flex;flex-wrap:wrap;gap:.5rem;font-size:.8rem">
        @foreach ($surat->waktuPerOrang() as $nama => $hari)
            <span style="border:1px solid {{ $abu }};border-radius:9999px;padding:.2rem .7rem">{{ $nama }}: <strong>{{ $hari }} hari</strong></span>
        @endforeach
    </div>

    <div style="display:flex;flex-direction:column;gap:.6rem">
        @foreach ($langkah as $i => $l)
            @continue($l['waktu'] === null)
            <div style="border:1px solid {{ $abu }};border-left:5px solid {{ $l['warna'] }};border-radius:.75rem;padding:.6rem .8rem">
                <div style="font-size:.85rem;font-weight:600">{{ $i + 1 }}. {{ $l['judul'] }} <span style="font-weight:400;opacity:.65">· {{ $l['waktu']->translatedFormat('j M Y H:i') }}</span></div>
                <div style="font-size:.75rem;opacity:.7">{{ $l['ket'] }}</div>
                @if ($l['isi'])
                    <div style="margin-top:.35rem;font-size:.85rem;white-space:pre-line">{{ $l['isi'] }}</div>
                @endif
                @if ($l['c']?->file_path)
                    @if ($bolehUnduh)
                        <a style="font-size:.8rem;text-decoration:underline" href="{{ route('surat-tugas.file', $l['c']) }}">Unduh: {{ $l['c']->file_nama }}</a>
                    @else
                        <div style="font-size:.8rem;opacity:.65">Lampiran: {{ $l['c']->file_nama }}</div>
                    @endif
                @endif
            </div>
        @endforeach
    </div>
</div>
