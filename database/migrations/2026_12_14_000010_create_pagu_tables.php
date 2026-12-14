<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Satu tahap pagu bisa punya beberapa versi (awal, Rev, Rev 2, Simulasi, ...).
        Schema::create('pagu_versis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_anggaran_id')->constrained()->cascadeOnDelete();
            $table->string('tahap', 20);               // kebutuhan, indikatif, anggaran, alokasi
            $table->unsignedInteger('nomor');          // urutan versi dalam tahap
            $table->string('label', 50);
            $table->text('alasan')->nullable();
            $table->unsignedBigInteger('pagu_batas')->nullable();
            $table->string('status', 10)->default('terbuka'); // terbuka, final
            $table->foreignId('sumber_versi_id')->nullable()->constrained('pagu_versis')->nullOnDelete();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ditetapkan_at')->nullable();
            $table->timestamps();

            $table->unique(['tahun_anggaran_id', 'tahap', 'nomor']);
        });

        // Item detil per versi. asal_rincian_id = ID internal item di Pagu Kebutuhan,
        // tetap sama di semua tahap walau kode sub komponen berubah.
        Schema::create('pagu_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pagu_versi_id')->constrained()->cascadeOnDelete();
            $table->foreignId('asal_rincian_id')->nullable()->constrained('rab_rincians')->nullOnDelete();
            $table->foreignId('rab_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('sub_komponen_id')->constrained('kode_anggarans');
            $table->foreignId('unit_id')->constrained('units');
            $table->foreignId('akun_id')->constrained('akuns');
            $table->string('kelompok')->nullable();
            $table->string('uraian');
            for ($i = 1; $i <= 4; $i++) {
                $table->decimal("f{$i}_vol", 15, 2)->nullable();
                $table->string("f{$i}_sat", 20)->nullable();
            }
            $table->decimal('volume', 18, 2)->default(0);
            $table->string('satuan', 20)->nullable();
            $table->unsignedBigInteger('harga_satuan')->default(0);
            $table->unsignedBigInteger('jumlah')->default(0);
            $table->foreignId('sumber_dana_id')->nullable()->constrained('sumber_danas');
            $table->foreignId('kppn_id')->nullable()->constrained('kppns');
            $table->string('catatan')->nullable();
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();

            $table->index(['pagu_versi_id', 'unit_id']);
            $table->unique(['pagu_versi_id', 'asal_rincian_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagu_items');
        Schema::dropIfExists('pagu_versis');
    }
};
