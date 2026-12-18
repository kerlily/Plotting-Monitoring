<?php

namespace Tests\Feature;

use App\Actions\AlurPermohonan;
use App\Enums\StatusPermohonan as S;
use App\Filament\Resources\Pemantauan\Pages\ListPemantauan;
use App\Models\Permohonan;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class TandaiDikabariTest extends TestCase
{
    use RefreshDatabase, MembuatData;

    private AlurPermohonan $alur;

    protected function setUp(): void
    {
        parent::setUp();
        $this->alur = app(AlurPermohonan::class);
        Filament::setCurrentPanel('admin');
    }

    private function selesai(array $ubah = [], string $desa = 'DESA TEST'): Permohonan
    {
        $p = $this->ajukan($this->wilayah('W01'), $ubah, $desa);
        $p->forceFill(['status' => S::Selesai, 'selesai_at' => now()])->save();

        return $p->fresh();
    }

    private function assertDitolak(callable $aksi): void
    {
        try {
            $aksi();
        } catch (AuthorizationException) {
            $this->assertTrue(true);

            return;
        }
        $this->fail('Seharusnya ditolak oleh policy.');
    }

    public function test_loket_menandai_dan_membatalkan_tanda_dikabari(): void
    {
        $loket = $this->user('LOKET');
        $p = $this->selesai();

        $this->alur->tandaiDikabari($p, $loket, true);
        $p->refresh();
        $this->assertNotNull($p->notif_wa_at);
        $this->assertSame($loket->name, $p->riwayat()->first()->aktor);
        $this->assertStringContainsString('dikabari', $p->riwayat()->first()->catatan);

        $this->alur->tandaiDikabari($p, $loket, false);
        $this->assertNull($p->fresh()->notif_wa_at);
    }

    public function test_hanya_loket_dan_hanya_untuk_berkas_selesai(): void
    {
        $w = $this->wilayah('W01');
        $loket = $this->user('LOKET');
        $selesai = $this->selesai();
        $baru = $this->ajukan($w, [], 'DESA LAIN');

        $this->assertDitolak(fn () => $this->alur->tandaiDikabari($baru, $loket, true)); // belum selesai
        foreach (['ADMIN', 'KASI', 'KOORDINATOR', 'PETUGAS'] as $role) {
            $this->assertDitolak(fn () => $this->alur->tandaiDikabari($selesai, $this->user($role, $w), true));
        }

        $this->assertNull($selesai->fresh()->notif_wa_at);
    }

    public function test_tidak_bisa_menandai_dua_kali(): void
    {
        $loket = $this->user('LOKET');
        $p = $this->selesai();
        $this->alur->tandaiDikabari($p, $loket, true);

        $this->expectException(ValidationException::class);
        $this->alur->tandaiDikabari($p, $loket, true);
    }

    public function test_tabel_loket_memindahkan_berkas_antar_tab(): void
    {
        $loket = $this->user('LOKET');
        $p = $this->selesai();
        $this->actingAs($loket);

        Livewire::test(ListPemantauan::class)->assertCanSeeTableRecords([$p]); // tab pertama: belum dikabari

        $this->alur->tandaiDikabari($p, $loket, true);

        Livewire::test(ListPemantauan::class)
            ->assertCanNotSeeTableRecords([$p])
            ->set('activeTab', 'sudah')
            ->assertCanSeeTableRecords([$p]);
    }

    public function test_menu_pemantauan_hanya_untuk_loket(): void
    {
        $this->actingAs($this->user('ADMIN'));

        Livewire::test(ListPemantauan::class)->assertForbidden();
    }
}
