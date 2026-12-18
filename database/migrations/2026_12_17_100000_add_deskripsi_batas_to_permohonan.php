<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('permohonan', function (Blueprint $table) {
            // alasan penataan batas, tampil di berita acara
            $table->text('deskripsi_batas')->nullable()->after('catatan_terakhir');
        });

        // samakan nama lama dengan config baru
        DB::table('permohonan')
            ->where('hasil_validasi', 'Tidak Dapat Diproses (Koordinat Salah)')
            ->update(['hasil_validasi' => 'Tidak Dapat Diproses']);
    }

    public function down(): void
    {
        Schema::table('permohonan', fn (Blueprint $table) => $table->dropColumn('deskripsi_batas'));
    }
};
