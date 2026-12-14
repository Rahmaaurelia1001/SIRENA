<?php

namespace Database\Seeders;

use App\Models\Pengaturan;
use Illuminate\Database\Seeder;

class PengaturanSeeder extends Seeder
{
    /** Isi awal kop; selanjutnya diubah admin di menu Pengaturan. */
    public function run(): void
    {
        $awal = [
            'kop_baris_1' => 'KEMENTERIAN PERHUBUNGAN',
            'kop_baris_2' => 'BADAN PENGEMBANGAN SUMBER DAYA MANUSIA PERHUBUNGAN',
            'nama_satker' => 'PUSAT PENGEMBANGAN SDM APARATUR PERHUBUNGAN',
            'kota' => 'Bogor',
        ];
        foreach ($awal as $k => $v) {
            Pengaturan::firstOrCreate(['kunci' => $k], ['nilai' => $v]);
        }
    }
}
