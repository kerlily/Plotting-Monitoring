<x-filament-widgets::widget>
    <x-filament::section>
        {{-- gaya ditulis langsung karena panel tidak memakai tema Tailwind sendiri --}}
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(11rem,1fr));gap:.75rem">
            @foreach ($this->getTombol() as $t)
                <x-filament::button tag="a" :href="$t['url']" :icon="$t['ikon']" size="md" color="gray">
                    {{ $t['label'] }}@if ($t['angka']) ({{ $t['angka'] }})@endif
                </x-filament::button>
            @endforeach
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
