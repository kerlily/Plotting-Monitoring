<?php

namespace App\Filament\Resources\Pemantauan;

use App\Actions\AlurPermohonan;
use App\Enums\StatusPermohonan as S;
use App\Filament\Resources\Pemantauan\Pages\ListPemantauan;
use App\Models\Permohonan;
use App\Support\FilterPermohonan;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Menu untuk petugas loket: memantau status berkas dan menandai pemohon yang sudah dikabari.
 * Sengaja TANPA halaman detail: tidak ada screenshot, koordinat, NIB, atau berita acara.
 */
class PemantauanResource extends Resource
{
    protected static ?string $model = Permohonan::class;
    protected static ?string $slug = 'pemantauan';
    protected static ?string $modelLabel = 'Berkas';
    protected static ?string $pluralModelLabel = 'Pemantauan Berkas';
    protected static ?string $navigationLabel = 'Pemantauan Berkas';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;
    protected static ?int $navigationSort = 1;

    public static function canViewAny(): bool { return auth()->user()?->isLoket() ?? false; }
    public static function canCreate(): bool { return false; }
    public static function canView(Model $record): bool { return false; }
    public static function canEdit(Model $record): bool { return false; }
    public static function canDelete(Model $record): bool { return false; }
    public static function canDeleteAny(): bool { return false; }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['desa', 'kecamatan', 'wilayah']);
    }

    /** Angka di menu: berkas selesai yang pemohonnya belum dikabari. */
    public static function getNavigationBadge(): ?string
    {
        $n = Permohonan::where('status', S::Selesai)->whereNull('notif_wa_at')->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Selesai, pemohon belum dikabari';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->searchPlaceholder('Cari no. berkas, pemohon, kuasa, desa, kecamatan')
            ->columns([
                TextColumn::make('nomor_berkas')->label('No. Berkas')
                    ->searchable()->fontFamily(FontFamily::Mono)->weight(FontWeight::Bold),
                TextColumn::make('nama_pemohon')->label('Pemohon')
                    ->searchable(['nama_pemohon', 'nama_kuasa'])
                    ->description(fn (Permohonan $record) => 'Kuasa: ' . $record->nama_kuasa),
                TextColumn::make('desa.nama')->label('Lokasi')
                    ->formatStateUsing(fn ($state) => Str::title($state))
                    ->description(fn (Permohonan $record) => Str::title($record->kecamatan->nama) . ' · ' . $record->wilayah->nama)
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query
                        ->orWhereHas('desa', fn (Builder $d) => $d->where('nama', 'like', "%{$search}%"))
                        ->orWhereHas('kecamatan', fn (Builder $k) => $k->where('nama', 'like', "%{$search}%"))),
                TextColumn::make('jenis_hak')->label('Hak')
                    ->searchable(['nomor_hak'])
                    ->description(fn (Permohonan $record) => 'No. ' . $record->nomor_hak),
                TextColumn::make('nomor_wa')->label('WhatsApp')
                    ->formatStateUsing(fn ($state) => '+' . $state)
                    ->url(fn (Permohonan $record): string => 'https://wa.me/' . $record->nomor_wa, true)
                    ->icon('heroicon-m-chat-bubble-left-ellipsis'),
                TextColumn::make('status')->badge(),
                TextColumn::make('hasil')->label('Hasil')->badge()
                    ->state(fn (Permohonan $record): ?string => match (true) {
                        $record->status !== S::Selesai => null,
                        $record->ditolak() => 'Ditolak',
                        $record->hasil_validasi === 'Penataan Batas' => 'Penataan Batas',
                        default => 'Selesai',
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'Ditolak' => 'danger',
                        'Penataan Batas' => 'warning',
                        'Selesai' => 'success',
                        default => 'gray',
                    })
                    // keterangan yang sama dengan yang dibaca pemohon di halaman lacak
                    ->description(fn (Permohonan $record): ?string => $record->status === S::Selesai
                        ? Str::limit((string) $record->deskripsi_hasil, 70) ?: null
                        : null)
                    ->placeholder('-'),
                TextColumn::make('dikabari')->label('Dikabari')->badge()
                    ->state(fn (Permohonan $record): ?string => $record->status === S::Selesai
                        ? ($record->notif_wa_at ? 'Sudah dikabari' : 'Belum dikabari')
                        : null)
                    ->color(fn (?string $state): string => match ($state) {
                        'Sudah dikabari' => 'success',
                        'Belum dikabari' => 'danger',
                        default => 'gray',
                    })
                    ->description(fn (Permohonan $record): ?string => $record->notif_wa_at?->format('d M Y H:i'))
                    ->placeholder('-'),
                TextColumn::make('selesai_at')->label('Selesai')
                    ->dateTime('d M Y H:i')->sortable()->placeholder('-'),
            ])
            ->filters([
                TernaryFilter::make('dikabari')->label('Dikabari')
                    ->placeholder('Semua')
                    ->trueLabel('Sudah dikabari')
                    ->falseLabel('Belum dikabari')
                    ->nullable()
                    ->attribute('notif_wa_at'),
                ...FilterPermohonan::daftar(wilayah: true, petugas: false),
            ], layout: FiltersLayout::AboveContentCollapsible)
            ->filtersFormColumns(3)
            ->deferFilters(false)
            ->recordActions([
                Action::make('kabari')
                    ->label('Sudah dikabari')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Permohonan $record): bool => auth()->user()->can('kabari', $record)
                        && $record->notif_wa_at === null)
                    ->action(fn (Permohonan $record) => self::tandai($record, true)),
                Action::make('batalKabari')
                    ->label('Batalkan tanda')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('gray')
                    ->visible(fn (Permohonan $record): bool => auth()->user()->can('kabari', $record)
                        && $record->notif_wa_at !== null)
                    ->requiresConfirmation()
                    ->modalHeading('Batalkan tanda sudah dikabari?')
                    ->action(fn (Permohonan $record) => self::tandai($record, false)),
            ])
            ->toolbarActions([])
            ->poll('60s');
    }

    private static function tandai(Permohonan $record, bool $sudah): void
    {
        try {
            app(AlurPermohonan::class)->tandaiDikabari($record, auth()->user(), $sudah);
        } catch (AuthorizationException) {
            Notification::make()->danger()->title('Aksi tidak diizinkan')
                ->body('Status berkas mungkin sudah berubah. Muat ulang halaman.')->send();

            return;
        } catch (ValidationException $e) {
            Notification::make()->warning()->title(collect($e->errors())->flatten()->first())->send();

            return;
        }

        Notification::make()->success()
            ->title($sudah ? 'Ditandai sudah dikabari' : 'Tanda dibatalkan')->send();
    }

    public static function getPages(): array
    {
        return ['index' => ListPemantauan::route('/')];
    }
}
