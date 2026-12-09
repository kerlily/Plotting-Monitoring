
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wilayah', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 3)->unique();
            $table->string('nama');
            $table->timestamps();
        });

        DB::table('wilayah')->insert([
            ['kode' => 'W01', 'nama' => 'Wilayah 1', 'created_at' => now(), 'updated_at' => now()],
            ['kode' => 'W02', 'nama' => 'Wilayah 2', 'created_at' => now(), 'updated_at' => now()],
            ['kode' => 'W03', 'nama' => 'Wilayah 3', 'created_at' => now(), 'updated_at' => now()],
            ['kode' => 'W04', 'nama' => 'Wilayah 4', 'created_at' => now(), 'updated_at' => now()],
            ['kode' => 'W05', 'nama' => 'Wilayah 5', 'created_at' => now(), 'updated_at' => now()],
            ['kode' => 'W06', 'nama' => 'Wilayah 6', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('wilayah');
    }
};
