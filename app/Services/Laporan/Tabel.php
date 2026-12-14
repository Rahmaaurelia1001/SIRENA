<?php

namespace App\Services\Laporan;

/**
 * Satu tabel laporan yang bisa ditulis ke Excel (satu sheet) maupun PDF (satu bagian).
 * Gaya baris: judul0..judul5 (tingkat pohon kode), akun, kelompok, item, sub (subtotal), total.
 */
class Tabel
{
    /** @var array<int, array{label:string, tipe:string, lebar:int}> */
    public array $kolom = [];

    /** @var array<int, array{sel:array, gaya:string}> */
    public array $baris = [];

    public array $ttd = [];

    public function __construct(
        public string $nama,
        public string $judul,
        public array $keterangan = [],
        public string $orientasi = 'landscape',
    ) {}

    /** tipe: teks, kode, angka (rupiah), desimal. lebar: perkiraan lebar kolom Excel. */
    public function kolom(string $label, string $tipe = 'teks', int $lebar = 12): static
    {
        $this->kolom[] = compact('label', 'tipe', 'lebar');

        return $this;
    }

    public function baris(array $sel, string $gaya = 'item'): static
    {
        $this->baris[] = ['sel' => array_values($sel), 'gaya' => $gaya];

        return $this;
    }
}
