<?php

namespace App\Models;

use App\Models\Concerns\TercatatAktivitas;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenisBelanja extends Model
{
    use TercatatAktivitas;

    public const NAMA_AKTIVITAS = 'jenis belanja';

    public function labelAktivitas(): string
    {
        return $this->nama;
    }

    protected $fillable = ['nama', 'awalan', 'urutan'];

    public function akuns(): HasMany
    {
        return $this->hasMany(Akun::class);
    }

    /** Jenis belanja untuk kode akun: awalan terpanjang yang cocok. */
    public static function untukKode(string $kode): ?self
    {
        return static::all()
            ->filter(fn (self $j) => str_starts_with($kode, $j->awalan))
            ->sortByDesc(fn (self $j) => strlen($j->awalan))
            ->first();
    }
}
