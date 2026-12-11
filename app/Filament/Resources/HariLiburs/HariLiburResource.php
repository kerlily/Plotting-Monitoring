<?php

namespace App\Filament\Resources\HariLiburs;

use App\Filament\Resources\HariLiburs\Pages\ManageHariLiburs;
use App\Models\HariLibur;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class HariLiburResource extends Resource
{
    protected static ?string $model = HariLibur::class;
    protected static ?string $modelLabel = 'Hari Libur';
    protected static ?string $pluralModelLabel = 'Hari Libur';
    protected static ?string $navigationLabel = 'Hari Libur';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;
    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';
    protected static ?int $navigationSort = 3;

    private static function admin(): bool { return auth()->user()?->isAdmin() ?? false; }

    public static function canViewAny(): bool { return self::admin(); }
    public static function canCreate(): bool { return self::admin(); }
    public static function canEdit(Model $record): bool { return self::admin(); }
    public static function canDelete(Model $record): bool { return self::admin(); }
    public static function canDeleteAny(): bool { return false; }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            DatePicker::make('tanggal')->label('Tanggal')->required()->native(false)->unique(ignoreRecord: true),
            TextInput::make('keterangan')->label('Keterangan')->maxLength(255)->placeholder('Contoh: Hari Natal'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('tanggal', 'desc')
            ->columns([
                TextColumn::make('tanggal')->label('Tanggal')->date('l, d M Y')->sortable(),
                TextColumn::make('keterangan')->label('Keterangan')->placeholder('-'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageHariLiburs::route('/')];
    }
}
