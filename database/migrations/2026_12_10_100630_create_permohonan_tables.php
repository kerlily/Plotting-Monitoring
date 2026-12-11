<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permohonan', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_berkas', 30)->unique();
            $table->unsignedSmallInteger('tahun');
            $table->unsignedInteger('nomor_urut');

            $table->string('nama_pemohon', 200);
            $table->string('nama_kuasa', 200);
            $table->string('nomor_wa', 20);

            $table->foreignId('wilayah_id')->constrained('wilayah')->restrictOnDelete();
            $table->foreignId('kecamatan_id')->constrained('kecamatan')->restrictOnDelete();
            $table->foreignId('desa_id')->constrained('desa')->restrictOnDelete();

            $table->string('jenis_hak', 50);
            $table->char('nomor_hak', 5);
            $table->char('nomor_su', 5);
            $table->unsignedSmallInteger('tahun_su');
            $table->string('keperluan', 50);

            $table->string('status', 20)->default('BARU');
            // petugas boleh dari wilayah mana saja; penempatan utamanya tetap di users.wilayah_id
            $table->foreignId('petugas_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('ditugaskan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('disetujui_oleh')->nullable()->constrained('users')->nullOnDelete();

            $table->string('hasil_validasi', 60)->nullable();
            $table->string('jenis_nib', 5)->nullable();       // NIB / NIBEL
            $table->string('nib', 9)->nullable();
            $table->decimal('koordinat_x', 15, 4)->nullable();
            $table->decimal('koordinat_y', 15, 4)->nullable();
            $table->text('catatan_terakhir')->nullable();

            $table->timestamp('ditugaskan_at')->nullable();
            $table->timestamp('selesai_at')->nullable();
            $table->timestamp('notif_wa_at')->nullable();
            $table->timestamps();

            $table->unique(['tahun', 'nomor_urut']);
            $table->index(['wilayah_id', 'status']);   // dipakai hitung kuota
            $table->index(['petugas_id', 'status']);
            // cegah permohonan ganda untuk hak yang sama (dicek di aplikasi)
            $table->index(['desa_id', 'jenis_hak', 'nomor_hak']);
        });

        Schema::create('riwayat_permohonan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('permohonan_id')->constrained('permohonan')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('aktor', 255);   // snapshot nama, tetap ada walau user dihapus
            $table->string('status', 20);
            $table->text('catatan')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('lampiran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('permohonan_id')->constrained('permohonan')->cascadeOnDelete();
            $table->foreignId('riwayat_id')->nullable()->constrained('riwayat_permohonan')->nullOnDelete();
            $table->string('jenis', 30);   // SU, KOORDINAT, SCREENSHOT, REVISI, BERITA_ACARA
            $table->string('disk', 30)->default('local');
            $table->string('path');
            $table->string('nama_asli');
            $table->string('mime', 100);
            $table->unsignedInteger('ukuran');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['permohonan_id', 'jenis']);
        });

        Schema::create('hari_libur', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->unique();
            $table->string('keterangan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hari_libur');
        Schema::dropIfExists('lampiran');
        Schema::dropIfExists('riwayat_permohonan');
        Schema::dropIfExists('permohonan');
    }
};
