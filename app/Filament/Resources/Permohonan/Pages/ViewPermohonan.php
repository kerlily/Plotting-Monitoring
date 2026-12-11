<?php

namespace App\Filament\Resources\Permohonan\Pages;

use App\Actions\AlurPermohonan;
use App\Enums\StatusPermohonan as S;
use App\Filament\Resources\Permohonan\PermohonanResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

class ViewPermohonan extends ViewRecord
{
    protected static string $resource = PermohonanResource::class;

    public function getTitle(): string
    {
        return $this->record->nomor_berkas;
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->aksiTugaskan(),
            $this->aksiMulai(),
            $this->aksiSerahkan(),
            $this->aksiRevisi(),
            $this->aksiPratinjau(),
            $this->aksiSetujui(),
            $this->aksiKirimWa()
        ];
    }

    private function boleh(string $ability): bool
    {
        return auth()->user()->can($ability, $this->record);
    }

    private function eksekusi(Action $action, callable $fn, string $sukses): void
    {
        try {
            $fn(app(AlurPermohonan::class), auth()->user());
        } catch (AuthorizationException) {
            Notification::make()->danger()->title('Aksi tidak diizinkan')
                ->body('Status berkas mungkin sudah berubah. Muat ulang halaman.')->send();
            $this->record->refresh();
            $action->cancel();
        } catch (ValidationException $e) {
            Notification::make()->danger()->title(collect($e->errors())->flatten()->first())->send();
            $action->halt(); // modal tetap terbuka supaya bisa diperbaiki
        } catch (\RuntimeException $e) {
            report($e);
            Notification::make()->danger()->title('Gagal membuat Berita Acara')->body($e->getMessage())->send();
            $action->halt();
        }

        $this->record->refresh();
        Notification::make()->success()->title($sukses)->send();
    }

    private function aksiTugaskan(): Action
    {
        return Action::make('tugaskan')
            ->label(fn () => $this->record->petugas_id ? 'Ganti Petugas' : 'Tugaskan Petugas')
            ->icon('heroicon-o-user-plus')
            ->visible(fn () => $this->boleh('tugaskan'))
            ->schema([
                Select::make('petugas_id')->label('Petugas')
                    ->options(fn () => User::query()
                        ->where('role', 'PETUGAS')->where('is_active', true)
                        ->with('wilayah')
                        ->withCount(['tugas as beban' => fn ($q) => $q->aktif()])
                        ->orderBy('name')->get()
                        ->mapWithKeys(fn (User $u) => [
                            $u->id => "{$u->name} · {$u->wilayah?->nama} · {$u->beban} berkas aktif",
                        ]))
                    ->searchable()
                    ->required()
                    ->helperText('Petugas wilayah lain boleh dipilih. Penempatan utamanya tidak berubah.'),
            ])
            ->action(fn (array $data, Action $action) => $this->eksekusi($action,
                fn (AlurPermohonan $alur, User $u) => $alur->tugaskan($this->record, $u, (int) $data['petugas_id']),
                'Petugas ditugaskan'));
    }

    private function aksiMulai(): Action
    {
        return Action::make('mulai')
            ->label(fn () => $this->record->status === S::Revisi ? 'Kerjakan Revisi' : 'Mulai Kerjakan')
            ->icon('heroicon-o-play')
            ->visible(fn () => $this->boleh('mulai'))
            ->requiresConfirmation()
            ->action(fn (Action $action) => $this->eksekusi($action,
                fn (AlurPermohonan $alur, User $u) => $alur->mulai($this->record, $u),
                'Status: dikerjakan'));
    }

    private function aksiSerahkan(): Action
    {
        $hasil = config('plotting.hasil_validasi');
        $perluBa = fn (Get $get) => (bool) ($hasil[$get('hasil_validasi')] ?? false);
        $punyaShot = fn () => $this->record->lampiran()->where('jenis', 'SCREENSHOT')->exists();

        return Action::make('serahkan')
            ->label('Serahkan ke Koordinator')
            ->icon('heroicon-o-paper-airplane')
            ->visible(fn () => $this->boleh('serahkan'))
            ->modalWidth('2xl')
            ->fillForm(fn () => [
                'hasil_validasi' => $this->record->hasil_validasi ?? array_key_first($hasil),
                'jenis_nib' => $this->record->jenis_nib ?? 'NIB',
                'nib' => $this->record->nib,
                'koordinat_x' => $this->record->koordinat_x,
                'koordinat_y' => $this->record->koordinat_y,
            ])
            ->schema([
                Radio::make('hasil_validasi')->label('Hasil Validasi')
                    ->options(array_combine(array_keys($hasil), array_keys($hasil)))
                    ->required()->live(),
                Grid::make(2)->visible($perluBa)->schema([
                    Select::make('jenis_nib')->label('Jenis')
                        ->options(['NIB' => 'NIB (5 angka)', 'NIBEL' => 'NIBEL (9 angka)'])
                        ->required()->live(),
                    TextInput::make('nib')->label('Nomor')->required()
                        ->regex(fn (Get $get) => $get('jenis_nib') === 'NIBEL' ? '/^\d{9}$/' : '/^\d{5}$/'),
                    TextInput::make('koordinat_x')->label('Koordinat X')->required()->numeric(),
                    TextInput::make('koordinat_y')->label('Koordinat Y')->required()->numeric(),
                ]),
                FileUpload::make('screenshot')->label('Screenshot hasil plotting (GeoKKP)')
                    ->visible($perluBa)
                    ->acceptedFileTypes(['image/png', 'image/jpeg'])
                    ->maxSize(2048)
                    ->disk('local')->directory('tmp-upload')->visibility('private')
                    ->storeFileNamesIn('screenshot_nama')
                    ->required(fn () => ! $punyaShot())
                    ->helperText(fn () => $punyaShot() ? 'Kosongkan untuk memakai screenshot sebelumnya.' : null),
                Textarea::make('catatan')->label('Catatan untuk koordinator (opsional)')->maxLength(2000)->rows(3),
            ])
            ->action(fn (array $data, Action $action) => $this->eksekusi($action,
                fn (AlurPermohonan $alur, User $u) => $alur->serahkan($this->record, $u, $data),
                'Diserahkan ke koordinator'));
    }

    private function aksiRevisi(): Action
    {
        return Action::make('revisi')
            ->label('Minta Revisi')
            ->color('danger')
            ->icon('heroicon-o-arrow-uturn-left')
            ->visible(fn () => $this->boleh('periksa'))
            ->schema([
                Textarea::make('catatan')->label('Catatan revisi untuk petugas')
                    ->required()->minLength(5)->maxLength(2000)->rows(4),
                FileUpload::make('file')->label('File pendukung (opsional)')
                    ->multiple()->maxFiles(5)
                    ->acceptedFileTypes(['application/pdf', 'image/png', 'image/jpeg'])
                    ->maxSize(2048)
                    ->disk('local')->directory('tmp-upload')->visibility('private')
                    ->storeFileNamesIn('file_nama'),
            ])
            ->action(fn (array $data, Action $action) => $this->eksekusi($action,
                fn (AlurPermohonan $alur, User $u) => $alur->mintaRevisi(
                    $this->record, $u, $data['catatan'], $data['file'] ?? [], $data['file_nama'] ?? []),
                'Dikembalikan ke petugas untuk revisi'));
    }

    private function aksiPratinjau(): Action
{
    return Action::make('pratinjauBa')
        ->label('Pratinjau Berita Acara')
        ->icon('heroicon-o-eye')
        ->color('gray')
        ->visible(fn () => $this->record->status === S::Diperiksa
            && (config('plotting.hasil_validasi')[$this->record->hasil_validasi] ?? false))
        ->url(fn () => route('berita-acara.pratinjau', $this->record), shouldOpenInNewTab: true);
}

    private function aksiSetujui(): Action
    {
        return Action::make('setujui')
            ->label('Setujui')
            ->color('success')
            ->icon('heroicon-o-check-circle')
            ->visible(fn () => $this->boleh('periksa'))
            ->requiresConfirmation()
            ->modalDescription('Berkas akan ditandai selesai dan slot antrean wilayah terbuka kembali.')
            ->schema([
                Textarea::make('catatan')->label('Catatan (opsional)')->maxLength(2000)->rows(2),
            ])
            ->action(fn (array $data, Action $action) => $this->eksekusi($action,
                fn (AlurPermohonan $alur, User $u) => $alur->setujui($this->record, $u, $data['catatan'] ?? null),
                'Berkas disetujui dan selesai'));
    }

        private function aksiKirimWa(): Action
    {
        return Action::make('kirimWa')
            ->label(fn () => $this->record->notif_wa_at ? 'Kirim WA Lagi' : 'Kirim WA ke Pemohon')
            ->icon('heroicon-o-chat-bubble-left-right')
            ->color('success')
            ->visible(fn () => $this->boleh('kirimWa'))
            ->url(fn () => route('wa.kirim', $this->record), shouldOpenInNewTab: true);
    }


}
