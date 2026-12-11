<?php

namespace Tests\Feature;

use App\Models\HariLibur;
use App\Support\JamLayanan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class JamLayananTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['plotting.layanan.abaikan' => false]);
    }

    private function tutup(string $waktu, bool $kirim = false): ?string
    {
        return JamLayanan::alasanTutup(Carbon::parse($waktu), $kirim);
    }

    public function test_jam_buka_dan_tutup(): void
    {
        // 2026-12-11 adalah hari Jumat
        $this->assertNotNull($this->tutup('2026-12-11 07:59'));
        $this->assertNull($this->tutup('2026-12-11 08:00'));
        $this->assertNull($this->tutup('2026-12-11 13:59'));
        $this->assertNotNull($this->tutup('2026-12-11 14:00'));
    }

    public function test_toleransi_hanya_untuk_kirim(): void
    {
        $this->assertNull($this->tutup('2026-12-11 14:05', true));
        $this->assertNotNull($this->tutup('2026-12-11 14:11', true));
        $this->assertNotNull($this->tutup('2026-12-11 14:05', false));
    }

    public function test_sabtu_dan_minggu_tutup(): void
    {
        $this->assertStringContainsString('Senin sampai Jumat', $this->tutup('2026-12-12 10:00')); // Sabtu
        $this->assertNotNull($this->tutup('2026-12-13 10:00')); // Minggu
    }

    public function test_hari_libur_custom(): void
    {
        HariLibur::create(['tanggal' => '2026-12-25', 'keterangan' => 'Natal']);

        $this->assertStringContainsString('Natal', $this->tutup('2026-12-25 10:00'));
        $this->assertNull($this->tutup('2026-12-24 10:00'));
    }

    public function test_buka_berikutnya(): void
    {
        $this->assertSame('2026-12-14 08:00', JamLayanan::bukaBerikutnya(Carbon::parse('2026-12-11 15:00'))->format('Y-m-d H:i'));
        $this->assertSame('2026-12-11 08:00', JamLayanan::bukaBerikutnya(Carbon::parse('2026-12-11 06:00'))->format('Y-m-d H:i'));

        // Jumat 25 Des libur, jadi setelah Kamis 24 Des sore berikutnya Senin 28 Des
        HariLibur::create(['tanggal' => '2026-12-25', 'keterangan' => 'Natal']);
        $this->assertSame('2026-12-28 08:00', JamLayanan::bukaBerikutnya(Carbon::parse('2026-12-24 15:00'))->format('Y-m-d H:i'));
    }
}
