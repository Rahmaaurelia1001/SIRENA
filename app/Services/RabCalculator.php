<?php

namespace App\Services;

use App\Models\Rab;
use App\Models\RabRincian;

/**
 * Satu-satunya tempat rumus RAB (BR-02 s.d. BR-04):
 * - VOL = hasil kali faktor volume yang diisi
 * - Jumlah item = VOL x Harga Satuan, apa adanya (dibulatkan ke rupiah terdekat saja)
 * - Jumlah kelompok/akun dan total RAB = penjumlahan anaknya
 */
class RabCalculator
{
    public static function volume(array $faktor): float
    {
        $isi = array_filter($faktor, fn ($v) => $v !== null && $v !== '');
        if ($isi === []) {
            return 0.0;
        }

        return round(array_product(array_map('floatval', $isi)), 2);
    }

    public static function jumlah(float $volume, int $harga): int
    {
        // Tanpa pembulatan ribuan (keputusan pengguna 14 Des 2026); round() hanya
        // mencegah sisa pecahan desimal, mis. 2,5 x 3 = 7,4999999.
        return (int) round($volume * $harga);
    }

    /** Hitung ulang semua baris dan total RAB, lalu simpan. */
    public function hitungUlang(Rab $rab): Rab
    {
        $rows = $rab->rincians()->get()->keyBy('id');
        $anak = $rows->groupBy(fn (RabRincian $r) => $r->parent_id ?? 0);

        $hitung = function (RabRincian $r) use (&$hitung, $anak): int {
            if ($r->jenis === 'item') {
                $r->volume = self::volume([$r->f1_vol, $r->f2_vol, $r->f3_vol, $r->f4_vol]);
                $r->jumlah = self::jumlah($r->volume, (int) $r->harga_satuan);
            } else {
                $r->jumlah = ($anak[$r->id] ?? collect())->sum(fn ($c) => $hitung($c));
            }
            if ($r->isDirty()) {
                $r->saveQuietly();
            }

            return $r->jumlah;
        };

        $total = ($anak[0] ?? collect())->sum(fn ($r) => $hitung($r));
        $rab->forceFill(['total' => $total])->save();

        return $rab;
    }
}
