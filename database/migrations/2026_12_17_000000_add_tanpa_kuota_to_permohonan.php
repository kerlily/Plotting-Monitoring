
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('permohonan', function (Blueprint $table) {
            // true = diinput pegawai dari panel, tidak mengurangi kuota
            $table->boolean('tanpa_kuota')->default(false)->after('keperluan');
        });
    }

    public function down(): void
    {
        Schema::table('permohonan', fn (Blueprint $table) => $table->dropColumn('tanpa_kuota'));
    }
};
