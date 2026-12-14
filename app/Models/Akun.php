<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Akun extends Model
{
    protected $fillable = ['kode', 'uraian', 'jenis_belanja', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** BR-05: jenis belanja mengikuti 2 digit awal akun. */
    public static function jenisDariKode(string $kode): string
    {
        return match (substr($kode, 0, 2)) {
            '51' => 'Pegawai',
            '52' => 'Barang',
            '53' => 'Modal',
            default => 'Lainnya',
        };
    }
}
