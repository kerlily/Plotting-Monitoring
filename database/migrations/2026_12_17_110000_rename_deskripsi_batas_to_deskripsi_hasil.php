<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('permohonan', function (Blueprint $table) {
            // alasan Penataan Batas / Tidak Dapat Diproses, dibaca pemohon di halaman lacak
            $table->renameColumn('deskripsi_batas', 'deskripsi_hasil');
        });
    }

    public function down(): void
    {
        Schema::table('permohonan', fn (Blueprint $table) => $table->renameColumn('deskripsi_hasil', 'deskripsi_batas'));
    }
};
