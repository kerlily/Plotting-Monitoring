<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surat_tugas_catatan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('surat_tugas_id')->constrained('surat_tugas')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('tipe', 10); // PROGRES, REVISI, BALASAN, SELESAI
            $table->foreignId('tujuan_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('isi')->nullable();
            $table->string('file_path')->nullable();
            $table->string('file_nama')->nullable();
            $table->timestamp('dibalas_at')->nullable();
            $table->timestamps();

            $table->index(['tujuan_id', 'dibalas_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surat_tugas_catatan');
    }
};
