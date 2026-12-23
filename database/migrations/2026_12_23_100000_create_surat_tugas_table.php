<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surat_tugas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wilayah_id')->constrained('wilayah');
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();

            $table->string('nomor_urut', 20);
            $table->unsignedTinyInteger('bulan');
            $table->unsignedSmallInteger('tahun');

            $table->string('nama_pemohon', 200);
            $table->string('jenis_tugas', 150);

            // nama/NIP disalin, supaya surat lama tidak berubah kalau akun diganti
            $table->string('koordinator_nama');
            $table->string('koordinator_nip', 20)->nullable();
            $table->string('koordinator_pangkat', 100);
            $table->string('asisten_nama');
            $table->string('asisten_nip', 30)->nullable();
            $table->string('asisten_pangkat', 100)->nullable();
            $table->json('pembantu');
            $table->string('kasi_nama')->nullable();
            $table->string('kasi_nip', 20)->nullable();

            $table->foreignId('kecamatan_id')->constrained('kecamatan');
            $table->foreignId('desa_id')->constrained('desa');
            $table->unsignedInteger('volume');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai')->nullable();
            $table->json('biaya');

            // AKTIF, SELESAI, DIBATALKAN (tombolnya dibuat di Tahap 3)
            $table->string('status', 20)->default('AKTIF');
            $table->timestamp('selesai_at')->nullable();
            $table->timestamps();

            $table->index(['wilayah_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surat_tugas');
    }
};
