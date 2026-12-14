<?php

namespace Database\Seeders;

use App\Models\Kppn;
use App\Models\SumberDana;
use Illuminate\Database\Seeder;

class SumberDanaKppnSeeder extends Seeder
{
    /** Isi awal; selanjutnya dikelola admin di menu Referensi. */
    public function run(): void
    {
        foreach (['RM' => 'Rupiah Murni', 'PNBP' => 'Penerimaan Negara Bukan Pajak', 'BLU' => 'Badan Layanan Umum'] as $kode => $nama) {
            SumberDana::firstOrCreate(['kode' => $kode], ['nama' => $nama]);
        }

        Kppn::firstOrCreate(['kode' => '023'], ['nama' => 'KPPN Bogor', 'is_default' => true]);
    }
}
