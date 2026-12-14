<?php

namespace Database\Seeders;

use App\Models\Satuan;
use Illuminate\Database\Seeder;

class SatuanSeeder extends Seeder
{
    /**
     * Isi awal satuan yang dipakai di longlist dan RAB 2027.
     * Setelah itu satuan dikelola admin di menu Referensi > Satuan.
     */
    public function run(): void
    {
        $satuan = [
            'OH' => 'Orang Hari', 'OK' => 'Orang Kali', 'OJ' => 'Orang Jam', 'OB' => 'Orang Bulan',
            'OT' => 'Orang Tahun', 'OS' => 'Orang Sesi', 'OP' => 'Orang Paket', 'ORG' => 'Orang',
            'PEG' => 'Pegawai', 'KEG' => 'Kegiatan', 'ANGK' => 'Angkatan', 'JP' => 'Jam Pelajaran',
            'HARI' => 'Hari', 'KALI' => 'Kali', 'BLN' => 'Bulan', 'THN' => 'Tahun',
            'UNIT' => 'Unit', 'BUAH' => 'Buah', 'PKT' => 'Paket', 'BUKU' => 'Buku',
            'RIM' => 'Rim', 'LSN' => 'Lusin', 'BOX' => 'Box', 'STEL' => 'Stel',
            'PAX' => 'Pax', 'LTR' => 'Liter', 'M2' => 'Meter Persegi', 'LISENSI' => 'Lisensi',
            'DOK' => 'Dokumen', 'LAY' => 'Layanan', 'LAP' => 'Laporan',
        ];

        foreach ($satuan as $kode => $nama) {
            Satuan::firstOrCreate(['kode' => $kode], ['nama' => $nama]);
        }
    }
}
