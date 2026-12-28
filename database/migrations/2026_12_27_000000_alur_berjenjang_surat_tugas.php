<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surat_tugas', function (Blueprint $table) {
            $table->string('tahap_di', 12)->default('UKUR')->after('status');
            $table->boolean('langsung')->default(false)->after('tahap_di');
        });

        Schema::table('surat_tugas_catatan', function (Blueprint $table) {
            $table->string('ke', 12)->nullable()->after('tipe');
        });

        DB::table('surat_tugas_catatan')->where('tipe', 'REVISI')->whereNull('dibalas_at')
            ->update(['dibalas_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('surat_tugas', fn (Blueprint $table) => $table->dropColumn(['tahap_di', 'langsung']));
        Schema::table('surat_tugas_catatan', fn (Blueprint $table) => $table->dropColumn('ke'));
    }
};
