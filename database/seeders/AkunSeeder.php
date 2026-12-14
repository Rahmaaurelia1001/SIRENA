<?php

namespace Database\Seeders;

use App\Models\Akun;
use Illuminate\Database\Seeder;

class AkunSeeder extends Seeder
{
    /**
     * Akun BAS (KEP-331/PB/2021) yang umum dipakai satker diklat.
     * Sementara, sampai daftar 46 akun dari longlist 2027 tersedia;
     * admin bisa menambah lewat menu Referensi Akun.
     */
    public function run(): void
    {
        $akun = [
            '511111' => 'Belanja Gaji Pokok PNS',
            '511119' => 'Belanja Pembulatan Gaji PNS',
            '511121' => 'Belanja Tunjangan Suami/Istri PNS',
            '511122' => 'Belanja Tunjangan Anak PNS',
            '511123' => 'Belanja Tunjangan Struktural PNS',
            '511124' => 'Belanja Tunjangan Fungsional PNS',
            '511125' => 'Belanja Tunjangan PPh PNS',
            '511126' => 'Belanja Tunjangan Beras PNS',
            '511129' => 'Belanja Uang Makan PNS',
            '511151' => 'Belanja Tunjangan Umum PNS',
            '512211' => 'Belanja Uang Lembur',
            '512411' => 'Belanja Pegawai (Tunjangan Khusus/Kinerja)',
            '521111' => 'Belanja Operasional Perkantoran',
            '521112' => 'Belanja Pengadaan Bahan Makanan',
            '521113' => 'Belanja Penambah Daya Tahan Tubuh',
            '521114' => 'Belanja Pengiriman Surat Dinas Pos Pusat',
            '521115' => 'Belanja Honor Operasional Satuan Kerja',
            '521119' => 'Belanja Barang Operasional Lainnya',
            '521211' => 'Belanja Bahan',
            '521213' => 'Belanja Honor Output Kegiatan',
            '521219' => 'Belanja Barang Non Operasional Lainnya',
            '521252' => 'Belanja Peralatan dan Mesin - Ekstrakomptabel',
            '521811' => 'Belanja Barang Persediaan Barang Konsumsi',
            '522111' => 'Belanja Langganan Listrik',
            '522112' => 'Belanja Langganan Telepon',
            '522113' => 'Belanja Langganan Air',
            '522141' => 'Belanja Sewa',
            '522151' => 'Belanja Jasa Profesi',
            '522191' => 'Belanja Jasa Lainnya',
            '523111' => 'Belanja Pemeliharaan Gedung dan Bangunan',
            '523112' => 'Belanja Barang Persediaan Pemeliharaan Gedung dan Bangunan',
            '523121' => 'Belanja Pemeliharaan Peralatan dan Mesin',
            '523123' => 'Belanja Barang Persediaan Pemeliharaan Peralatan dan Mesin',
            '524111' => 'Belanja Perjalanan Dinas Biasa',
            '524113' => 'Belanja Perjalanan Dinas Dalam Kota',
            '524114' => 'Belanja Perjalanan Dinas Paket Meeting Dalam Kota',
            '524119' => 'Belanja Perjalanan Dinas Paket Meeting Luar Kota',
            '524211' => 'Belanja Perjalanan Dinas Biasa - Luar Negeri',
            '532111' => 'Belanja Modal Peralatan dan Mesin',
            '533111' => 'Belanja Modal Gedung dan Bangunan',
            '536111' => 'Belanja Modal Lainnya',
        ];

        foreach ($akun as $kode => $uraian) {
            Akun::updateOrCreate(
                ['kode' => (string) $kode],
                ['uraian' => $uraian, 'jenis_belanja' => Akun::jenisDariKode((string) $kode)],
            );
        }
    }
}
