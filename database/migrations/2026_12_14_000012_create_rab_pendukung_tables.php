<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // F-12: catatan pemeriksa per baris RAB (Kabid/Kabag atau Umper), bisa ditandai selesai oleh PIC.
        Schema::create('rab_catatans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rab_id')->constrained()->cascadeOnDelete();
            $table->foreignId('rab_rincian_id')->nullable()->constrained('rab_rincians')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('isi');
            $table->timestamp('selesai_at')->nullable();
            $table->foreignId('selesai_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // F-11: lampiran dokumen pendukung (opsional).
        Schema::create('rab_lampirans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rab_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('nama');
            $table->string('path');
            $table->unsignedBigInteger('ukuran')->default(0);
            $table->string('mime', 120)->nullable();
            $table->timestamps();
        });

        // F-13: penanda notifikasi terakhir dibaca.
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('notif_dibaca_at')->nullable();
        });

        // Utama/Pendukung ikut ke item tahap pagu.
        Schema::table('pagu_items', function (Blueprint $table) {
            $table->string('peran', 10)->nullable()->after('kppn_id');
        });
    }

    public function down(): void
    {
        Schema::table('pagu_items', fn (Blueprint $t) => $t->dropColumn('peran'));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('notif_dibaca_at'));
        Schema::dropIfExists('rab_lampirans');
        Schema::dropIfExists('rab_catatans');
    }
};
