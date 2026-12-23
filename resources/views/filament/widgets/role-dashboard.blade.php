@php
    $user = auth()->user();

    $roles = [
        'ADMIN' => 'Administrator',
        'KASI' => 'Kepala Seksi',
        'KOORDINATOR' => 'Koordinator Wilayah',
        'PETUGAS' => 'Petugas Pemetaan',
        'LOKET' => 'Loket Pelayanan',
        'PENGELOLA_ST' => 'Pengelola Surat Tugas',
    ];

    $descriptions = [
        'ADMIN' => 'Kelola akun pengguna dan pantau seluruh aktivitas Monitoring Plotting.',
        'KASI' => 'Atur koordinator dan petugas di wilayah kerja Anda.',
        'KOORDINATOR' => 'Tugaskan petugas dan periksa hasil plotting di wilayah Anda.',
        'PETUGAS' => 'Kerjakan permohonan yang ditugaskan kepada Anda.',
        'LOKET' => 'Pantau berkas yang sudah selesai dan informasikan ke pemohon.',
        'PENGELOLA_ST' => 'Buat dan kelola surat tugas pengukuran di wilayah Anda.',
    ];
@endphp

<x-filament-widgets::widget>
    <x-filament::section>
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Dashboard Monitoring Plotting</p>
                <h2 class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">Selamat datang, {{ $user->name }}!</h2>
                <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">{{ $descriptions[$user->role] ?? 'Selamat bekerja.' }}</p>
            </div>

            <div class="flex flex-col gap-2 sm:items-end">
                <x-filament::badge>{{ $roles[$user->role] ?? $user->role }}</x-filament::badge>
                @if (! $user->isPengelolaSt() && $user->bisaKelolaSuratTugas())
                    <x-filament::badge color="info">Pengelola Surat Tugas</x-filament::badge>
                @endif
                <span class="text-sm text-gray-500 dark:text-gray-400">NIP: {{ $user->nip }}</span>
            </div>
        </div>

        <div class="mt-6 border-t border-gray-200 pt-4 dark:border-gray-700">
            <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Wilayah Penempatan</p>
            <p class="mt-1 text-base font-semibold text-gray-900 dark:text-white">
                @if (in_array($user->role, ['ADMIN', 'LOKET'], true))
                    Seluruh Wilayah Kerja
                @else
                    {{ $user->wilayah?->nama ?? 'Belum ditentukan' }}
                @endif
            </p>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
