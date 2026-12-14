<?php

namespace App\Models;

use App\Models\Concerns\TercatatAktivitas;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Pengaturan extends Model
{
    use TercatatAktivitas;

    public const NAMA_AKTIVITAS = 'pengaturan';

    /** Daftar isian yang bisa diatur admin (kunci => label). Nilainya data, bukan kode. */
    public const ISIAN = [
        'kop_baris_1' => 'Kop baris 1 (kementerian)',
        'kop_baris_2' => 'Kop baris 2 (unit eselon I/II)',
        'nama_satker' => 'Nama satker',
        'kode_satker' => 'Kode satker',
        'alamat' => 'Alamat',
        'kota' => 'Kota (untuk tempat tanda tangan)',
    ];

    protected $primaryKey = 'kunci';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['kunci', 'nilai'];

    public function labelAktivitas(): string
    {
        return self::ISIAN[$this->kunci] ?? $this->kunci;
    }

    public static function semua(): array
    {
        return Cache::rememberForever('pengaturan', fn () => array_merge(array_fill_keys(array_keys(self::ISIAN), null), static::pluck('nilai', 'kunci')->all()));
    }

    public static function simpan(array $data): void
    {
        foreach (array_intersect_key($data, self::ISIAN) as $k => $v) {
            static::updateOrCreate(['kunci' => $k], ['nilai' => $v]);
        }
        Cache::forget('pengaturan');
    }
}
