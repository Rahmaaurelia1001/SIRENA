<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rabs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_anggaran_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sub_komponen_id')->constrained('kode_anggarans')->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained('units');
            $table->decimal('volume', 15, 2)->default(1);
            $table->string('satuan', 30)->nullable();
            // draft, diajukan, dikembalikan, disetujui, diterima
            $table->string('status', 20)->default('draft');
            $table->unsignedBigInteger('total')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tahun_anggaran_id', 'sub_komponen_id']);
        });

        // Baris RAB bertingkat: akun > kelompok (opsional, bisa bersarang) > item.
        Schema::create('rab_rincians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rab_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('rab_rincians')->cascadeOnDelete();
            $table->string('jenis', 10); // akun, kelompok, item
            $table->foreignId('akun_id')->nullable()->constrained('akuns');
            $table->string('uraian')->nullable();
            for ($i = 1; $i <= 4; $i++) {
                $table->decimal("f{$i}_vol", 15, 2)->nullable();
                $table->string("f{$i}_sat", 20)->nullable();
            }
            $table->decimal('volume', 18, 2)->default(0);       // hasil kali faktor (dihitung)
            $table->string('satuan', 20)->nullable();            // satuan hasil, mis. OH
            $table->unsignedBigInteger('harga_satuan')->default(0);
            $table->unsignedBigInteger('jumlah')->default(0);    // dihitung, termasuk total akun/kelompok
            $table->foreignId('sumber_dana_id')->nullable()->constrained('sumber_danas');
            $table->foreignId('kppn_id')->nullable()->constrained('kppns');
            $table->string('peran', 10)->nullable();              // utama / pendukung
            $table->string('catatan')->nullable();
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rab_rincians');
        Schema::dropIfExists('rabs');
    }
};
