<?php

namespace App\Filament\Resources\SuratTugas;

use App\Filament\Resources\SuratTugas\Pages\CreateSuratTugas;
use App\Filament\Resources\SuratTugas\Pages\EditSuratTugas;
use App\Filament\Resources\SuratTugas\Pages\ListSuratTugas;
use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\SuratTugas;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class SuratTugasResource extends Resource
{
    protected static ?string $model = SuratTugas::class;
    protected static ?string $slug = 'surat-tugas';
    protected static ?string $modelLabel = 'Surat Tugas';
    protected static ?string $pluralModelLabel = 'Surat Tugas';
    protected static ?string $navigationLabel = 'Surat Tugas';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;
    protected static ?int $navigationSort = 3;

    /** Dua pos biaya yang selalu ada di surat. */
    private const DI = ['502', '503'];

    public static function wilayahId(): ?int
    {
        return auth()->user()?->wilayahDikelola?->id;
    }

    public static function canViewAny(): bool { return auth()->user()?->bisaKelolaSuratTugas() ?? false; }
    public static function canCreate(): bool { return static::canViewAny(); }
    public static function canEdit(Model $record): bool
    {
        return static::canViewAny() && $record->wilayah_id === static::wilayahId() && $record->status === 'AKTIF';
    }
    public static function canDelete(Model $record): bool { return false; }
    public static function canDeleteAny(): bool { return false; }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('wilayah_id', static::wilayahId() ?? 0)
            ->with(['desa', 'kecamatan']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Surat')->columns(2)->schema([
                TextInput::make('nomor_urut')->label('Nomor urut')->required()->maxLength(20)
                    ->helperText('Sesuai dokumen offline. Kode, bulan romawi, dan tahun terisi otomatis.')
                    ->regex('/^[0-9A-Za-z.\-]+$/')
                    ->rule(fn (?SuratTugas $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record) {
                        $ada = SuratTugas::where('wilayah_id', static::wilayahId())
                            ->where('tahun', $record?->tahun ?? now()->year)
                            ->where('nomor_urut', $value)
                            ->where('status', '!=', 'DIBATALKAN')
                            ->when($record, fn (Builder $q) => $q->whereKeyNot($record->id))
                            ->exists();

                        if ($ada) {
                            $fail('Nomor ini sudah dipakai pada tahun yang sama.');
                        }
                    }),
                TextInput::make('nama_pemohon')->label('Nama Pemohon')->required()->maxLength(200),
                Select::make('jenis_tugas')->label('Jenis tugas')->required()->live()
                    ->options(array_combine(SuratTugas::JENIS_TUGAS, SuratTugas::JENIS_TUGAS)
                        + ['Lainnya' => 'Lainnya (tulis sendiri)']),
                TextInput::make('jenis_tugas_lain')->label('Tulis jenis tugas')->maxLength(150)
                    ->visible(fn (Get $get): bool => $get('jenis_tugas') === 'Lainnya')
                    ->required(fn (Get $get): bool => $get('jenis_tugas') === 'Lainnya'),
            ]),

            Section::make('Koordinator')->columns(2)->schema([
                TextInput::make('koordinator_nama')->label('Nama')->disabled()->dehydrated(false)
                    ->default(fn () => SuratTugas::koordinator(static::wilayahId() ?? 0)?->name)
                    ->placeholder('Belum ada koordinator aktif di wilayah ini'),
                TextInput::make('koordinator_pangkat')->label('Pangkat / Golongan')->required()->maxLength(100)
                    ->default(fn () => SuratTugas::where('wilayah_id', static::wilayahId())
                        ->where('koordinator_nip', SuratTugas::koordinator(static::wilayahId() ?? 0)?->nip)
                        ->latest('id')->value('koordinator_pangkat')),
            ]),

            Section::make('Asisten Surveyor Kadaster')->columns(2)->schema([
                Select::make('asisten_id')->label('Petugas Ukur')->required()->searchable()
                    ->options(fn (): array => SuratTugas::pilihanPetugasUkur()),
                TextInput::make('asisten_pangkat')->label('Pangkat / Golongan (opsional)')->maxLength(100),
            ]),

            Section::make('Pembantu Ukur')->schema([
                Repeater::make('pembantu')->hiddenLabel()->columns(3)
                    ->minItems(1)->maxItems(2)->defaultItems(1)->reorderable(false)
                    ->addActionLabel('Tambah pembantu ukur')
                    ->schema([
                        TextInput::make('nama')->label('Nama')->required()->maxLength(200),
                        TextInput::make('nip')->label('NIP (opsional)')->maxLength(30),
                        TextInput::make('pangkat')->label('Pangkat / Golongan (opsional)')->maxLength(100),
                    ]),
            ]),

            Section::make('Lokasi dan Volume')->columns(3)->schema([
                Select::make('kecamatan_id')->label('Kecamatan')->required()->live()
                    ->options(fn (): array => Kecamatan::where('wilayah_id', static::wilayahId())
                        ->orderBy('nama')->pluck('nama', 'id')->map(fn ($n) => Str::title($n))->all())
                    ->afterStateUpdated(fn (Set $set) => $set('desa_id', null)),
                Select::make('desa_id')->label('Desa/Kelurahan')->required()->searchable()
                    ->options(fn (Get $get): array => Desa::where('kecamatan_id', $get('kecamatan_id'))
                        ->orderBy('nama')->pluck('nama', 'id')->map(fn ($n) => Str::title($n))->all()),
                TextInput::make('volume')->label('Volume')->suffix('m2')->required()
                    ->integer()->minValue(1)->maxValue(100000000),
            ]),

            Section::make('Waktu')->columns(2)->schema([
                DatePicker::make('tanggal_mulai')->label('Mulai tanggal')->required()->default(now()->toDateString()),
                DatePicker::make('tanggal_selesai')->label('Sampai tanggal (opsional)')->afterOrEqual('tanggal_mulai'),
            ]),

            Section::make('Biaya dibebankan pada')->columns(2)->schema(
                collect(self::DI)->flatMap(fn (string $di, int $i): array => [
                    TextInput::make("biaya.{$i}.nomor")->label("DI {$di} - nomor")->required()
                        ->rule('digits_between:1,6')->validationAttribute("nomor DI {$di}"),
                    TextInput::make("biaya.{$i}.tahun")->label('Tahun')->required()
                        ->integer()->minValue(2000)->maxValue(2100)->default(now()->year),
                ])->all()
            ),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('nomor_urut')->label('Nomor')
                    ->formatStateUsing(fn (SuratTugas $record): string => $record->nomor)
                    ->searchable(),
                TextColumn::make('nama_pemohon')->label('Pemohon')->searchable(),
                TextColumn::make('jenis_tugas')->label('Jenis tugas')->wrap(),
                TextColumn::make('desa.nama')->label('Lokasi')
                    ->formatStateUsing(fn ($state) => Str::title($state))
                    ->description(fn (SuratTugas $record) => Str::title($record->kecamatan->nama)),
                TextColumn::make('tanggal_mulai')->label('Mulai')->date('d M Y')->sortable()
                    ->description(fn (SuratTugas $record): ?string => $record->terlambat()
                        ? 'LEWAT ' . SuratTugas::BATAS_HARI . ' HARI (' . $record->lamaHari() . ' hari)' : null)
                    ->color(fn (SuratTugas $record): ?string => $record->terlambat() ? 'danger' : null)
                    ->icon(fn (SuratTugas $record): ?string => $record->terlambat() ? 'heroicon-o-exclamation-triangle' : null),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn (string $state): string => SuratTugas::STATUS[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'AKTIF' => 'warning',
                        'SELESAI' => 'success',
                        default => 'gray',
                    }),
            ])
            ->filters([SelectFilter::make('status')->options(SuratTugas::STATUS)])
            ->recordActions([
                Action::make('cetak')->label('Cetak PDF')->icon('heroicon-o-printer')
                    ->url(fn (SuratTugas $record): string => route('surat-tugas.cetak', $record), true),
                EditAction::make(),
                Action::make('batalkan')->label('Batalkan')->icon('heroicon-o-x-circle')->color('danger')
                    ->visible(fn (SuratTugas $record): bool => static::canEdit($record))
                    ->requiresConfirmation()
                    ->modalDescription('Surat yang dibatalkan tidak bisa diaktifkan lagi.')
                    ->action(fn (SuratTugas $record) => $record->update(['status' => 'DIBATALKAN'])),
            ])
            ->toolbarActions([]);
    }

    /** Ubah pilihan "Lainnya" menjadi teks yang disimpan. */
    public static function rapikan(array $data): array
    {
        if (($data['jenis_tugas'] ?? null) === 'Lainnya') {
            $data['jenis_tugas'] = $data['jenis_tugas_lain'];
        }
        unset($data['jenis_tugas_lain']);

        $data['biaya'] = collect(self::DI)
            ->map(fn (string $di, int $i): array => ['di' => $di] + $data['biaya'][$i])
            ->all();

        return $data;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSuratTugas::route('/'),
            'create' => CreateSuratTugas::route('/create'),
            'edit' => EditSuratTugas::route('/{record}/edit'),
        ];
    }
}
