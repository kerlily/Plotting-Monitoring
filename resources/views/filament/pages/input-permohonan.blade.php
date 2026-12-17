<x-filament-panels::page>
    @if ($nomorBerkas)
        <x-filament::section>
            <p>Permohonan tersimpan. Berikan nomor berkas ini ke pemohon:</p>
            <p style="font:700 1.5rem ui-monospace,monospace;margin:.5rem 0">{{ $nomorBerkas }}</p>
            <x-filament::link :href="route('lacak', ['nomor' => $nomorBerkas])" target="_blank">
                Buka halaman lacak
            </x-filament::link>
        </x-filament::section>
    @endif

    <form wire:submit="simpan">
        {{ $this->form }}

        <x-filament::button type="submit" wire:loading.attr="disabled" style="margin-top:1.5rem">
            Simpan permohonan
        </x-filament::button>
    </form>
</x-filament-panels::page>
