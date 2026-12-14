<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aktivitas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('aksi', 20);              // tambah, ubah, hapus, atau aksi khusus (impor, terima, ...)
            $table->string('subjek_tipe', 40)->nullable();
            $table->unsignedBigInteger('subjek_id')->nullable();
            $table->string('keterangan');
            $table->json('perubahan')->nullable();   // {kolom: [lama, baru]}
            $table->foreignId('rab_id')->nullable()->constrained()->nullOnDelete();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['subjek_tipe', 'subjek_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aktivitas');
    }
};
