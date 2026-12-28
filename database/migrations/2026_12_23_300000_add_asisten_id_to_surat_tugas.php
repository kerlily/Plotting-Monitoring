<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surat_tugas', function (Blueprint $table) {
            $table->foreignId('asisten_id')->nullable()->after('koordinator_pangkat')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('ditugaskan_at')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('surat_tugas', function (Blueprint $table) {
            $table->dropForeign(['asisten_id']);
            $table->dropColumn(['asisten_id', 'ditugaskan_at']);
        });
    }
};
