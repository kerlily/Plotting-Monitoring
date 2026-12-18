<?php

namespace App\Support;

use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\Permohonan;
use App\Models\User;
use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/** Filter tabel permohonan yang dipakai bersama (daftar petugas/koordinator/kasi/admin, nanti juga loket). */
class FilterPermohonan
{
    /**
     * @param  bool  $wilayah  tampilkan filter wilayah (untuk yang melihat lebih dari satu wilayah)
     * @param  bool  $petugas  tampilkan filter petugas
     * @return array<int, \Filament\Tables\Filters\BaseFilter>
     */
    public static function daftar(bool $wilayah = false, bool $petugas = false): array
    {
        $jenisHak = config('plotting.jenis_hak');
        $keperluan = config('plotting.keperluan');

        return array_values(array_filter([
            $wilayah
                ? SelectFilter::make('wilayah_id')->label('Wilayah')->relationship('wilayah', 'nama')
                : null,

            Filter::make('lokasi')
                ->label('Lokasi')
                ->columnSpan(2)
                ->columns(2)
                ->schema([
                    Select::make('kecamatan_id')->label('Kecamatan')
                        ->options(fn (): array => self::kecamatan())
                        ->searchable()->live()
                        ->afterStateUpdated(fn (Set $set) => $set('desa_id', null)),
                    Select::make('desa_id')->label('Desa/Kelurahan')
                        ->options(fn (Get $get): array => self::desa($get('kecamatan_id')))
                        ->placeholder('Pilih kecamatan dulu')
                        ->searchable(),
                ])
                ->query(fn (Builder $query, array $data): Builder => $query
                    ->when($data['kecamatan_id'] ?? null, fn (Builder $q, $id) => $q->where('kecamatan_id', $id))
                    ->when($data['desa_id'] ?? null, fn (Builder $q, $id) => $q->where('desa_id', $id)))
                ->indicateUsing(function (array $data): array {
                    $i = [];
                    if (! empty($data['kecamatan_id'])) {
                        $i[] = 'Kecamatan: ' . Str::title((string) Kecamatan::whereKey($data['kecamatan_id'])->value('nama'));
                    }
                    if (! empty($data['desa_id'])) {
                        $i[] = 'Desa: ' . Str::title((string) Desa::whereKey($data['desa_id'])->value('nama'));
                    }

                    return $i;
                }),

            SelectFilter::make('jenis_hak')->label('Jenis Hak')
                ->options(array_combine($jenisHak, $jenisHak)),

            SelectFilter::make('keperluan')->label('Keperluan')
                ->options(array_combine($keperluan, $keperluan)),

            SelectFilter::make('hasil')->label('Hasil Akhir')
                ->options(['valid' => 'Valid', 'batas' => 'Penataan Batas', 'tolak' => 'Ditolak'])
                ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                    'valid' => $query->where('hasil_validasi', 'Valid Tekstual dan Spasial'),
                    'batas' => $query->where('hasil_validasi', 'Penataan Batas'),
                    'tolak' => $query->where('hasil_validasi', Permohonan::HASIL_TOLAK),
                    default => $query,
                }),

            $petugas
                ? SelectFilter::make('petugas_id')->label('Petugas')
                    ->options(fn (): array => self::daftarPetugas())->searchable()
                : null,

            Filter::make('masuk')
                ->label('Tanggal masuk')
                ->columnSpan(2)
                ->columns(2)
                ->schema([
                    DatePicker::make('dari')->label('Masuk dari')->native(false),
                    DatePicker::make('sampai')->label('Masuk sampai')->native(false),
                ])
                ->query(fn (Builder $query, array $data): Builder => $query
                    ->when($data['dari'] ?? null, fn (Builder $q, $v) => $q->whereDate('created_at', '>=', $v))
                    ->when($data['sampai'] ?? null, fn (Builder $q, $v) => $q->whereDate('created_at', '<=', $v)))
                ->indicateUsing(function (array $data): array {
                    $i = [];
                    if (! empty($data['dari'])) {
                        $i[] = 'Masuk dari ' . Carbon::parse($data['dari'])->translatedFormat('j M Y');
                    }
                    if (! empty($data['sampai'])) {
                        $i[] = 'Masuk sampai ' . Carbon::parse($data['sampai'])->translatedFormat('j M Y');
                    }

                    return $i;
                }),
        ]));
    }

    /** Admin dan loket melihat semua kecamatan; peran lain hanya kecamatan di wilayahnya. */
    private static function kecamatan(): array
    {
        $u = auth()->user();

        return Kecamatan::query()
            ->when(! in_array($u?->role, ['ADMIN', 'LOKET'], true),
                fn (Builder $q) => $q->where('wilayah_id', $u?->wilayah_id ?? 0))
            ->orderBy('nama')
            ->pluck('nama', 'id')
            ->map(fn ($n) => Str::title($n))
            ->all();
    }

    private static function desa(mixed $kecamatanId): array
    {
        if (! $kecamatanId) {
            return [];
        }

        return Desa::where('kecamatan_id', $kecamatanId)
            ->orderBy('nama')
            ->pluck('nama', 'id')
            ->map(fn ($n) => Str::title($n))
            ->all();
    }

    private static function daftarPetugas(): array
    {
        $u = auth()->user();

        return User::query()
            ->where('role', 'PETUGAS')
            ->when($u?->role !== 'ADMIN', fn (Builder $q) => $q->where('wilayah_id', $u?->wilayah_id ?? 0))
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }
}
