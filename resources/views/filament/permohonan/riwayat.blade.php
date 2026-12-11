<ol style="display:grid;gap:.9rem;margin:0;padding:0;list-style:none">
    @foreach ($getRecord()->riwayat()->with('lampiran')->get() as $r)
        <li style="border-left:2px solid rgba(127,127,127,.35);padding-left:.75rem">
            <div style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap">
                <x-filament::badge :color="$r->status->getColor()">{{ $r->status->getLabel() }}</x-filament::badge>
                <span style="font-size:.8rem;opacity:.7">{{ $r->created_at->format('d M Y H:i') }} · {{ $r->aktor }}</span>
            </div>
            @if ($r->catatan)
                <p style="margin:.35rem 0 0;font-size:.875rem;white-space:pre-line">{{ $r->catatan }}</p>
            @endif
            @foreach ($r->lampiran as $l)
                <div style="margin-top:.25rem">
                    <x-filament::link :href="route('lampiran.unduh', $l)" target="_blank" icon="heroicon-m-paper-clip" size="sm">
                        {{ $l->nama_asli }}
                    </x-filament::link>
                </div>
            @endforeach
        </li>
    @endforeach
</ol>
