<?php

namespace Database\Seeders;

use App\Models\Akun;
use App\Models\JenisBelanja;
use Illuminate\Database\Seeder;

class AkunSeeder extends Seeder
{
    /**
     * Isi awal saja: 46 akun BAS dari Longlist Pagu TA 2027.
     * Setelah itu akun dikelola admin di menu Referensi > Akun BAS.
     * Hanya menambah yang belum ada, tidak menimpa perubahan admin.
     */
    public function run(): void
    {
        $akun = [
            '511111' => 'Belanja Gaji Pokok PNS',
            '511119' => 'Belanja Pembulatan Gaji PNS',
            '511121' => 'Belanja Tunj. Suami/Istri PNS',
            '511122' => 'Belanja Tunj. Anak PNS',
            '511123' => 'Belanja Tunj. Struktural PNS',
            '511124' => 'Belanja Tunj. Fungsional PNS',
            '511125' => 'Belanja Tunj. PPh PNS',
            '511126' => 'Belanja Tunj. Beras PNS',
            '511129' => 'Belanja Uang Makan PNS',
            '511151' => 'Belanja Tunjangan Umum PNS',
            '511611' => 'Belanja Gaji Pokok PPPK',
            '511619' => 'Belanja Pembulatan Gaji PPPK',
            '511621' => 'Belanja Tunjangan Suami/Istri PPPK',
            '511622' => 'Belanja Tunjangan Anak PPPK',
            '511624' => 'Belanja Tunjangan Fungsional PPPK',
            '511625' => 'Belanja Tunjangan Beras PPPK',
            '511628' => 'Belanja Uang Makan PPPK',
            '511633' => 'Belanja Tunjangan Umum PPPK',
            '512211' => 'Belanja Uang Lembur',
            '512212' => 'Belanja Uang Makan PPPK',
            '512411' => 'Belanja pegawai (Tunjangan Khusus/Kegiatan)',
            '512414' => 'Belanja Pegawai Tunjangan Kinerja PPPK',
            '521111' => 'Belanja Keperluan Perkantoran',
            '521115' => 'Honor Operasional Satuan Kerja',
            '521119' => 'Belanja Barang Operasional Lainnya',
            '521211' => 'Belanja Bahan',
            '521213' => 'Honor Output Kegiatan',
            '521219' => 'Belanja Barang Non Operasional Lainnya',
            '521811' => 'Belanja Barang Persediaan Barang Konsumsi',
            '522111' => 'Belanja Langganan Listrik',
            '522112' => 'Belanja Langganan Telepon',
            '522119' => 'Belanja Langganan Daya dan Jasa Lainnya',
            '522121' => 'Belanja Jasa Profesi',
            '522131' => 'Belanja Jasa Konsultan',
            '522141' => 'Belanja Sewa',
            '522151' => 'Belanja Jasa Profesi',
            '522191' => 'Belanja Jasa Lainnya',
            '523111' => 'Belanja Biaya Pemeliharaan Gedung dan Bangunan',
            '523121' => 'Belanja Biaya Pemeliharaan Peralatan dan Mesin',
            '523123' => 'Belanja Barang Persediaan Pemeliharaan Peralatan dan Mesin',
            '523133' => 'Belanja Biaya Pemeliharaan Jaringan',
            '524111' => 'Belanja Perjalanan Dinas Biasa',
            '524119' => 'Belanja Perjalanan Dinas Paket Meeting Luar Kota',
            '524211' => 'Belanja Perjalanan Dinas Luar Negeri',
            '532111' => 'Belanja Modal Peralatan dan Mesin',
            '536111' => 'Belanja Modal Lainnya',
        ];

        foreach ($akun as $kode => $uraian) {
            $kode = (string) $kode;
            Akun::firstOrCreate(
                ['kode' => $kode],
                ['uraian' => $uraian, 'jenis_belanja_id' => JenisBelanja::untukKode($kode)?->id],
            );
        }
    }
}
