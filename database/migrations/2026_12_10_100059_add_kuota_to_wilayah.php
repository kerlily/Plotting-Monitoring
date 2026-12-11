<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wilayah', function (Blueprint $table) {
            // batas permohonan yang belum selesai per wilayah
            $table->unsignedSmallInteger('kuota_aktif')->default(20)->after('nama');
        });
    }

    public function down(): void
    {
        Schema::table('wilayah', fn (Blueprint $table) => $table->dropColumn('kuota_aktif'));
    }
};
