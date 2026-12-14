<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Jenis belanja dan awalan kode akunnya dikelola admin (BR-05), bukan di kode program.
        Schema::create('jenis_belanjas', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 50)->unique();
            $table->string('awalan', 6)->unique();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();
        });

        Schema::create('satuans', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama', 100);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $now = now();
        foreach ([['Pegawai', '51', 1], ['Barang', '52', 2], ['Modal', '53', 3]] as [$nama, $awalan, $urutan]) {
            DB::table('jenis_belanjas')->insert(compact('nama', 'awalan', 'urutan') + ['created_at' => $now, 'updated_at' => $now]);
        }

        Schema::table('akuns', function (Blueprint $table) {
            $table->foreignId('jenis_belanja_id')->nullable()->after('uraian')->constrained('jenis_belanjas')->nullOnDelete();
        });

        foreach (DB::table('jenis_belanjas')->get() as $jenis) {
            DB::table('akuns')->where('jenis_belanja', $jenis->nama)->update(['jenis_belanja_id' => $jenis->id]);
        }

        Schema::table('akuns', function (Blueprint $table) {
            $table->dropColumn('jenis_belanja');
        });
    }

    public function down(): void
    {
        Schema::table('akuns', function (Blueprint $table) {
            $table->string('jenis_belanja', 20)->default('');
        });
        foreach (DB::table('jenis_belanjas')->get() as $jenis) {
            DB::table('akuns')->where('jenis_belanja_id', $jenis->id)->update(['jenis_belanja' => $jenis->nama]);
        }
        Schema::table('akuns', function (Blueprint $table) {
            $table->dropConstrainedForeignId('jenis_belanja_id');
        });
        Schema::dropIfExists('satuans');
        Schema::dropIfExists('jenis_belanjas');
    }
};
