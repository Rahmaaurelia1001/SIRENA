<?php

namespace Database\Seeders;

use App\Models\TahunAnggaran;
use Illuminate\Database\Seeder;

class TahunAnggaranSeeder extends Seeder
{
    /** Isi awal; selanjutnya dikelola admin di menu Tahun Anggaran. */
    public function run(): void
    {
        if (TahunAnggaran::exists()) {
            return;
        }

        TahunAnggaran::create(['tahun' => 2027, 'status' => 'selesai']);
        TahunAnggaran::create(['tahun' => 2028, 'status' => 'input_rab', 'batas_input' => '2027-01-15', 'is_default' => true]);
    }
}
