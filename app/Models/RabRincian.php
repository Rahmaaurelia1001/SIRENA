<?php

namespace App\Models;

use App\Models\Concerns\TercatatAktivitas;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RabRincian extends Model
{
    use TercatatAktivitas;

    public const NAMA_AKTIVITAS = 'baris RAB';

    protected array $abaikanAktivitas = ['volume', 'jumlah', 'urutan'];

    public function labelAktivitas(): string
    {
        return $this->jenis === 'akun' ? 'akun '.($this->akun?->kode ?? '') : '"'.$this->uraian.'"';
    }

    public function rabIdAktivitas(): ?int
    {
        return $this->rab_id;
    }

    protected $fillable = [
        'rab_id', 'parent_id', 'jenis', 'akun_id', 'uraian',
        'f1_vol', 'f1_sat', 'f2_vol', 'f2_sat', 'f3_vol', 'f3_sat', 'f4_vol', 'f4_sat',
        'volume', 'satuan', 'harga_satuan', 'jumlah', 'sumber_dana_id', 'kppn_id', 'peran', 'catatan', 'urutan',
    ];

    protected function casts(): array
    {
        $c = ['volume' => 'float', 'harga_satuan' => 'integer', 'jumlah' => 'integer'];
        for ($i = 1; $i <= 4; $i++) {
            $c["f{$i}_vol"] = 'float';
        }

        return $c;
    }

    public function rab(): BelongsTo
    {
        return $this->belongsTo(Rab::class);
    }

    public function akun(): BelongsTo
    {
        return $this->belongsTo(Akun::class);
    }
}
