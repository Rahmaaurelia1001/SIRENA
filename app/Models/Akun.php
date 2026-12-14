<?php

namespace App\Models;

use App\Models\Concerns\TercatatAktivitas;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Akun extends Model
{
    use TercatatAktivitas;

    public const NAMA_AKTIVITAS = 'akun';

    public function labelAktivitas(): string
    {
        return "{$this->kode} {$this->uraian}";
    }

    protected $fillable = ['kode', 'uraian', 'jenis_belanja_id', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function jenisBelanja(): BelongsTo
    {
        return $this->belongsTo(JenisBelanja::class);
    }
}
