@php
    $user = auth()->user();

    $roles = [
        'ADMIN' => 'Administrator',
        'KASI' => 'Kepala Seksi',
        'KOORDINATOR' => 'Koordinator Wilayah',
        'PETUGAS' => 'Petugas Pemetaan',
    ];

    $descriptions = [
        'ADMIN' => 'Kelola akun pengguna dan pantau seluruh aktivitas Monitoring Plotting.',
        'KASI' => 'Pantau perkembangan pekerjaan pada wilayah kerja Anda.',
        'KOORDINATOR' => 'Kelola permohonan dan penugasan petugas di wilayah kerja Anda.',
        'PETUGAS' => 'Lihat dan kerjakan permohonan yang telah ditugaskan kepada Anda.',
    ];
@endphp

<div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-900">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Dashboard Monitoring Plotting
            </p>

            <h2 class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">
                Selamat datang, {{ $user->name }}!
            </h2>

            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                {{ $descriptions[$user->role] ?? 'Selamat bekerja.' }}
            </p>
        </div>

        <div class="flex flex-col gap-2 sm:items-end">
            <span class="inline-flex w-fit rounded-full bg-primary-100 px-3 py-1 text-sm font-semibold text-primary-700 dark:bg-primary-500/10 dark:text-primary-400">
                {{ $roles[$user->role] ?? $user->role }}
            </span>

            <span class="text-sm text-gray-500 dark:text-gray-400">
                NIP: {{ $user->nip }}
            </span>
        </div>
    </div>

    <div class="mt-6 border-t border-gray-200 pt-4 dark:border-gray-700">
        <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">
            Wilayah Penempatan
        </p>

        <p class="mt-1 text-base font-semibold text-gray-900 dark:text-white">
            @if ($user->role === 'ADMIN')
                Seluruh Wilayah Kerja
            @else
                {{ $user->wilayah?->kode }} — {{ $user->wilayah?->nama ?? 'Belum ditentukan' }}
            @endif
        </p>
    </div>
</div>
