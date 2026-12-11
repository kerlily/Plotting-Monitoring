<?php

namespace App\Filament\Resources\Permohonan;

use App\Enums\StatusPermohonan as S;
use App\Filament\Resources\Permohonan\Pages\ListPermohonan;
use App\Filament\Resources\Permohonan\Pages\ViewPermohonan;
use App\Filament\Resources\Permohonan\Schemas\PermohonanInfolist;
use App\Filament\Resources\Permohonan\Tables\PermohonanTable;
use App\Models\Permohonan;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PermohonanResource extends Resource
{
    protected static ?string $model = Permohonan::class;
    protected static ?string $slug = 'permohonan';
    protected static ?string $modelLabel = 'Permohonan';
    protected static ?string $pluralModelLabel = 'Permohonan';
    protected static ?string $navigationLabel = 'Permohonan';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;
    protected static ?int $navigationSort = 1;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->visibleTo(auth()->user())
            ->with(['wilayah', 'kecamatan', 'desa', 'petugas']);
    }

    /** Angka di menu: berkas yang menunggu tindakan user ini. */
    public static function getNavigationBadge(): ?string
    {
        $u = auth()->user();
        $status = match (true) {
            $u->isKoordinator() => [S::Baru, S::Diperiksa],
            $u->isPetugas() => [S::Ditugaskan, S::Revisi],
            default => null,
        };
    if (! $status) {
            return null;
        }

        $n = Permohonan::visibleTo($u)
            ->where(fn (Builder $q) => $q
                ->whereIn('status', $status)
                ->orWhere(fn (Builder $q) => $q->where('status', S::Selesai)->whereNull('notif_wa_at')))
            ->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Menunggu tindakan Anda';
    }

    public static function infolist(Schema $schema): Schema
    {
        return PermohonanInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PermohonanTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPermohonan::route('/'),
            'view' => ViewPermohonan::route('/{record}'),
        ];
    }
}
