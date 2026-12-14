<?php

namespace App\Models;

use App\Models\Concerns\TercatatAktivitas;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaguItem extends Model
{
    use TercatatAktivitas;

    public const NAMA_AKTIVITAS = 'item pagu';

    protected array $abaikanAktivitas = ['volume', 'jumlah'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        $c = ['volume' => 'float', 'harga_satuan' => 'integer', 'jumlah' => 'integer'];
        for ($i = 1; $i <= 4; $i++) {
            $c["f{$i}_vol"] = 'float';
        }

        return $c;
    }

    public function labelAktivitas(): string
    {
        $v = $this->versi;

        return '"'.$this->uraian.'" ('.($v ? $v->tahap_label.' '.$v->label : '').')';
    }

    public function rabIdAktivitas(): ?int
    {
        return $this->rab_id;
    }

    public function akun(): BelongsTo
    {
        return $this->belongsTo(Akun::class);
    }

    public function versi(): BelongsTo
    {
        return $this->belongsTo(PaguVersi::class, 'pagu_versi_id');
    }
}
