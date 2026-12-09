
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('nip', 20)->nullable()->unique()->after('id');
            $table->string('role', 20)->nullable()->after('password');
            $table->foreignId('wilayah_id')
                ->nullable()
                ->after('role')
                ->constrained('wilayah')
                ->nullOnDelete();
            $table->boolean('is_active')->default(true)->after('wilayah_id');

            $table->string('email')->nullable()->change();
            $table->timestamp('email_verified_at')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['wilayah_id']);
            $table->dropUnique(['nip']);
            $table->dropColumn([
                'nip',
                'role',
                'wilayah_id',
                'is_active',
            ]);

            $table->string('email')->nullable(false)->change();
        });
    }
};
