<?php

namespace App\Filament\Pages;

use App\Actions\BuatPermohonan;
use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\Wilayah;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Input permohonan oleh pegawai untuk pemohon yang datang ke kantor. Tidak dibatasi jam layanan. */
class InputPermohonan extends Page
{
    protected string $view = 'filament.pages.input-permohonan';
    protected static ?string $title = 'Input Permohonan';
    protected static ?string $navigationLabel = 'Input Permohonan';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPencilSquare;
    protected static ?int $navigationSort = 2;

    public ?array $data = [];
    public ?string $nomorBerkas = null;

    public static function canAccess(): bool
    {
        $u = auth()->user();

        return (bool) $u?->is_active && ! $u->hanyaSuratTugas();
    }

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('Data Pemohon')->columns(2)->schema([
                TextInput::make('nama_pemohon')->label('Nama Pemohon')->required()->maxLength(200),
                TextInput::make('nama_kuasa')->label('Nama Kuasa')->required()->maxLength(200),
                TextInput::make('nomor_wa')->label('Nomor WhatsApp')->required()->maxLength(16)
                    ->placeholder('081234567890')
                    ->rule('regex:/^(\+?62|0)?8\d{7,11}$/')
                    ->validationMessages(['regex' => 'Nomor WA tidak valid (contoh: 081234567890).'])
                    ->helperText('4 digit terakhir dipakai pemohon untuk melacak berkas.'),
            ]),

            Section::make('Lokasi Tanah')->columns(3)->schema([
                Select::make('wilayah_id')->label('Wilayah')->required()->live()
                    ->options(fn (): array => Wilayah::query()->orderBy('kode')->pluck('nama', 'id')->all())
                    ->afterStateUpdated(function (Set $set) {
                        $set('kecamatan_id', null);
                        $set('desa_id', null);
                    }),
                Select::make('kecamatan_id')->label('Kecamatan')->required()->live()
                    ->options(fn (Get $get): array => Kecamatan::where('wilayah_id', $get('wilayah_id'))
                        ->orderBy('nama')->pluck('nama', 'id')->map(fn ($n) => Str::title($n))->all())
                    ->afterStateUpdated(fn (Set $set) => $set('desa_id', null)),
                Select::make('desa_id')->label('Desa/Kelurahan')->required()->searchable()
                    ->options(fn (Get $get): array => Desa::where('kecamatan_id', $get('kecamatan_id'))
                        ->orderBy('nama')->pluck('nama', 'id')->map(fn ($n) => Str::title($n))->all()),
            ]),

            Section::make('Data Hak & Surat Ukur')->columns(2)->schema([
                Select::make('jenis_hak')->label('Jenis Hak')->required()
                    ->options(array_combine(config('plotting.jenis_hak'), config('plotting.jenis_hak'))),
                TextInput::make('nomor_hak')->label('Nomor Hak (5 angka)')->required()->rule('digits:5'),
                TextInput::make('nomor_su')->label('Nomor SU (5 angka)')->required()->rule('digits:5'),
                TextInput::make('tahun_su')->label('Tahun SU')->required()
                    ->integer()->minValue(1900)->maxValue(now()->year),
                Select::make('keperluan')->label('Keperluan')->required()
                    ->options(array_combine(config('plotting.keperluan'), config('plotting.keperluan'))),
            ]),

            Section::make('Berkas')->columns(2)->schema([
                $this->unggah('file_su', 'Upload SU', 'su'),
                $this->unggah('file_koordinat', 'Upload Koordinat', 'koordinat'),
            ]),
        ]);
    }

    /** Aturan file sama dengan form publik (StorePermohonanRequest). */
    private function unggah(string $nama, string $label, string $jenis): FileUpload
    {
        $c = config("plotting.upload.{$jenis}");

        return FileUpload::make($nama)->label($label)->required()
            ->storeFiles(false) // disimpan oleh BuatPermohonan
            ->maxSize(config('plotting.upload_max_kb'))
            ->rules(['extensions:' . implode(',', $c['ext']), 'mimetypes:' . implode(',', $c['mime'])])
            ->helperText(strtoupper(implode(', ', $c['ext'])) . ', maks. ' . intdiv(config('plotting.upload_max_kb'), 1024) . ' MB');
    }

    public function simpan(BuatPermohonan $buat): void
    {
        abort_unless(static::canAccess(), 403);

        $data = $this->form->getState();
        $su = $data['file_su'];
        $koordinat = $data['file_koordinat'];
        unset($data['file_su'], $data['file_koordinat']);

        // 0812..., 62812..., +62812... disimpan sebagai 62812...
        $data['nomor_wa'] = '62' . preg_replace('/^(62|0)/', '', preg_replace('/\D/', '', $data['nomor_wa']));

        try {
            $p = $buat($data, $su, $koordinat, auth()->user());
        } catch (ValidationException $e) {
            // permohonan ganda
            Notification::make()->danger()->title(collect($e->errors())->flatten()->first())->persistent()->send();

            throw ValidationException::withMessages(
                collect($e->errors())->mapWithKeys(fn ($pesan, $k) => ["data.{$k}" => $pesan])->all()
            );
        }

        $this->nomorBerkas = $p->nomor_berkas;
        $this->form->fill();

        Notification::make()->success()->title("Tersimpan: {$p->nomor_berkas}")->send();
        $this->js('window.scrollTo({ top: 0, behavior: "smooth" })');
    }
}
