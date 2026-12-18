<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\CreateUser;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class RoleLoketTest extends TestCase
{
    use RefreshDatabase, MembuatData;

    public function test_loket_bisa_masuk_panel_tapi_tidak_boleh_melihat_berkas(): void
    {
        $w = $this->wilayah('W01');
        $loket = $this->user('LOKET');
        $p = $this->ajukan($w);
        $lampiran = $p->lampiran()->firstOrFail();

        $this->assertNull($loket->wilayah_id);
        $this->assertTrue($loket->canAccessPanel(Filament::getPanel('admin')));

        $this->assertFalse($loket->can('viewAny', $p::class));
        $this->assertFalse($loket->can('view', $p));
        $this->actingAs($loket)->get(route('lampiran.unduh', $lampiran))->assertForbidden();
    }

    public function test_loket_nonaktif_tidak_bisa_masuk_panel(): void
    {
        $loket = $this->user('LOKET', aktif: false);

        $this->assertFalse($loket->canAccessPanel(Filament::getPanel('admin')));
    }

    public function test_hanya_admin_yang_boleh_membuat_akun_loket(): void
    {
        $kasi = $this->user('KASI', $this->wilayah('W01'));
        $admin = $this->user('ADMIN');

        $this->assertArrayNotHasKey('LOKET', $kasi->roleYangBolehDiatur());
        $this->assertArrayHasKey('LOKET', $admin->roleYangBolehDiatur());

        // loket tidak terikat wilayah, walau form mengirim wilayah
        $data = CreateUser::amankan(['role' => 'LOKET', 'wilayah_id' => 3], $admin);
        $this->assertNull($data['wilayah_id']);
    }
}
