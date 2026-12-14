<?php

namespace Database\Seeders;

use App\Models\Kppn;
use App\Models\SumberDana;
use Illuminate\Database\Seeder;

class SumberDanaKppnSeeder extends Seeder
{
    private function awal(): array
    {
        return ['RM' => 'Rupiah Murni', 'PNBP' => 'Penerimaan Negara Bukan Pajak', 'BLU' => 'Badan Layanan Umum'];
    }

    /** Isi awal; selanjutnya dikelola admin di menu Referensi. */
    public function run(): void
    {
        foreach ($this->awal() as $kode => $nama) {
            SumberDana::firstOrCreate(['kode' => $kode], ['nama' => $nama, 'is_default' => $kode === array_key_first($this->awal())]);
        }

        Kppn::firstOrCreate(['kode' => '023'], ['nama' => 'KPPN Bogor', 'is_default' => true]);
    }
}
