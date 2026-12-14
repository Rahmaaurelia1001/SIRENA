<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tahun_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun')->unique();
            // persiapan, input_rab, indikatif, anggaran, alokasi, selesai
            $table->string('status', 20)->default('persiapan');
            $table->date('batas_input')->nullable();
            // TA yang terbuka otomatis saat pengguna masuk
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tahun_anggarans');
    }
};
