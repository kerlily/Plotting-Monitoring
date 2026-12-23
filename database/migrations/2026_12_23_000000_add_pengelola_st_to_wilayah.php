<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wilayah', function (Blueprint $table) {
            // satu kolom = hanya ada 1 pengelola surat tugas per wilayah
            $table->foreignId('pengelola_st_id')->nullable()->unique()->after('kuota_aktif')
                ->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('wilayah', function (Blueprint $table) {
            $table->dropForeign(['pengelola_st_id']);
            $table->dropUnique(['pengelola_st_id']);
            $table->dropColumn('pengelola_st_id');
        });
    }
};
