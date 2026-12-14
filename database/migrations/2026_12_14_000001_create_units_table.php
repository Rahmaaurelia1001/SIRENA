<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->nullable()->unique();
            $table->string('nama');
            // bidang / bagian / kelompok = induk tempat Kabid/Kabag; unit = tempat PIC
            $table->string('jenis', 20)->default('unit');
            $table->foreignId('parent_id')->nullable()->constrained('units')->nullOnDelete();
            // Unit induk yang menyetujui RAB; kosong = induknya sendiri (WI -> Bagian Umum)
            $table->foreignId('approver_unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('nip', 30)->nullable()->unique()->after('name');
            $table->string('role', 20)->default('pic')->after('email');
            $table->foreignId('unit_id')->nullable()->after('role')->constrained('units')->nullOnDelete();
            $table->boolean('is_active')->default(true)->after('unit_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('unit_id');
            $table->dropColumn(['nip', 'role', 'is_active']);
        });
        Schema::dropIfExists('units');
    }
};
