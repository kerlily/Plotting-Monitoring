@php
    $label = [
        'SU' => 'Surat Ukur',
        'KOORDINAT' => 'Koordinat',
        'SCREENSHOT' => 'Screenshot Plotting',
        'BERITA_ACARA' => 'Berita Acara',
    ];
    $daftar = $getRecord()->lampiran->where('jenis', '!=', 'REVISI')->sortBy('id');
@endphp

<div style="display:grid;gap:.5rem">
    @forelse ($daftar as $l)
        <div>
            <span style="font-size:.75rem;opacity:.7">{{ $label[$l->jenis] ?? $l->jenis }}</span><br>
            <x-filament::link :href="route('lampiran.unduh', $l)" target="_blank" icon="heroicon-m-paper-clip">
                {{ $l->nama_asli }}
            </x-filament::link>
        </div>
    @empty
        <p style="font-size:.875rem;opacity:.7">Belum ada berkas.</p>
    @endforelse
</div>
