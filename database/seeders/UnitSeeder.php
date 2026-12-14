<?php

namespace Database\Seeders;

use App\Models\Unit;
use Illuminate\Database\Seeder;

class UnitSeeder extends Seeder
{
    /**
     * Isi awal struktur unit dari blueprint dan longlist 2027.
     * Setelah itu unit dikelola admin di menu Referensi > Unit.
     */
    public function run(): void
    {
        $struktur = [
            ['Bidang Struktural & Fungsional', 'bidang', [
                ['SF 1', 'Diklat Struktural & Fungsional'],
                ['SF 2', 'Penjaminan Mutu Struktural & Fungsional'],
            ]],
            ['Bidang Manajerial', 'bidang', [
                ['MJR 1', 'Diklat Manajerial'],
                ['MJR 2', 'Penjaminan Mutu Manajerial'],
            ]],
            ['Bidang Perencanaan', 'bidang', [
                ['REN 1', 'Program'],
                ['REN 2', 'Evaluasi'],
            ]],
            ['Bagian Umum', 'bagian', [
                ['UMUM 1', 'Kepegawaian'],
                ['UMUM 2', 'Keuangan & Rumah Tangga (Perpustakaan, Klinik, Keuangan)'],
                ['UMUM 3', 'Umum Perencanaan'],
            ]],
            ['Kelompok Jabatan Fungsional', 'kelompok', [
                ['WI', 'Widyaiswara'],
            ]],
        ];

        foreach ($struktur as [$namaInduk, $jenis, $anak]) {
            $induk = Unit::firstOrCreate(
                ['nama' => $namaInduk, 'parent_id' => null],
                ['jenis' => $jenis],
            );

            foreach ($anak as [$kode, $nama]) {
                Unit::firstOrCreate(
                    ['kode' => $kode],
                    ['nama' => $nama, 'jenis' => 'unit', 'parent_id' => $induk->id],
                );
            }
        }

        // K-06: RAB Widyaiswara disetujui Kabag Umum.
        $bagianUmum = Unit::where('nama', 'Bagian Umum')->whereNull('parent_id')->first();
        Unit::where('kode', 'WI')->whereNull('approver_unit_id')->update(['approver_unit_id' => $bagianUmum->id]);
    }
}
