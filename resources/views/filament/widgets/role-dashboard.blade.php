@php
    $user = auth()->user();

    $peran = [\App\Models\User::ROLES[$user->role] ?? $user->role];

    if ($user->role !== 'PETUGAS_UKUR' && $user->bisaUkur()) {
        $peran[] = 'Petugas Ukur';
    }
    if ($user->role !== 'PENGELOLA_ST' && $user->bisaKelolaSuratTugas()) {
        $peran[] = 'Operator';
    }

    $wilayah = in_array($user->role, ['ADMIN', 'LOKET', 'PETUGAS_UKUR'], true)
        ? 'Seluruh wilayah'
        : ($user->wilayah?->nama ?? 'Wilayah belum ditentukan');
@endphp

<x-filament-widgets::widget>
    <x-filament::section>
        {{-- gaya ditulis langsung karena panel tidak memakai tema Tailwind sendiri --}}
        <div style="display:flex;flex-wrap:wrap;gap:.75rem;align-items:center;justify-content:space-between">
            <div>
                <div style="font-size:1.25rem;font-weight:700">Halo, {{ $user->name }}</div>
                <div style="font-size:.85rem;opacity:.65">{{ $wilayah }} · {{ now()->translatedFormat('l, j F Y') }}</div>
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:.4rem">
                @foreach ($peran as $p)
                    <x-filament::badge>{{ $p }}</x-filament::badge>
                @endforeach
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
