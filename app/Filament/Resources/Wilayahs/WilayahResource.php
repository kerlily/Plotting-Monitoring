<?php

namespace App\Filament\Resources\Wilayahs;

use App\Filament\Resources\Wilayahs\Pages\ManageWilayahs;
use App\Models\Wilayah;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class WilayahResource extends Resource
{
    protected static ?string $model = Wilayah::class;
    protected static ?string $modelLabel = 'Wilayah';
    protected static ?string $pluralModelLabel = 'Wilayah & Kuota';
    protected static ?string $navigationLabel = 'Wilayah & Kuota';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;
    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';
    protected static ?int $navigationSort = 2;

    public static function canViewAny(): bool { return auth()->user()?->isAdmin() ?? false; }
    public static function canCreate(): bool { return false; }
    public static function canEdit(Model $record): bool { return auth()->user()?->isAdmin() ?? false; }
    public static function canDelete(Model $record): bool { return false; }
    public static function canDeleteAny(): bool { return false; }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withCount(['kecamatan', 'permohonan as aktif_count' => fn ($q) => $q->aktif()])
            ->orderBy('kode');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('kode')->label('Kode')->disabled()->dehydrated(false),
            TextInput::make('nama')->label('Nama Wilayah')->required()->maxLength(100),
            TextInput::make('kuota_aktif')->label('Kuota antrean aktif')
                ->helperText('Batas permohonan yang belum selesai. Pemohon baru tidak bisa mengajukan ke wilayah ini kalau sudah penuh.')
                ->required()->integer()->minValue(1)->maxValue(1000),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('kode')->label('Kode'),
                TextColumn::make('nama')->label('Wilayah'),
                TextColumn::make('kecamatan_count')->label('Kecamatan'),
                TextColumn::make('aktif_count')->label('Antrean aktif'),
                TextColumn::make('kuota_aktif')->label('Kuota'),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageWilayahs::route('/')];
    }
}
