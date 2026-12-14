<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pohon kode RKA-K/L per tahun: Program > Kegiatan > KRO > RO > Komponen > Sub Komponen.
        Schema::create('kode_anggarans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_anggaran_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('kode_anggarans')->cascadeOnDelete();
            $table->string('level', 20);
            $table->string('kode', 30);
            $table->string('uraian');
            $table->string('satuan', 30)->nullable();
            // Sub Komponen: unit pemilik (PIC yang mengisi RAB-nya)
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            // Komponen: operasional / non_operasional (BR-05)
            $table->string('sifat', 20)->nullable();
            $table->unsignedInteger('urutan')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['tahun_anggaran_id', 'level']);
        });

        Schema::create('sumber_danas', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama', 100);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('kppns', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama', 100);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kppns');
        Schema::dropIfExists('sumber_danas');
        Schema::dropIfExists('kode_anggarans');
    }
};
