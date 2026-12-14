<?php

namespace App\Models;

use App\Models\Concerns\TercatatAktivitas;
use Illuminate\Database\Eloquent\Model;

class SumberDana extends Model
{
    use TercatatAktivitas;

    public const NAMA_AKTIVITAS = 'sumber dana';

    public function labelAktivitas(): string
    {
        return $this->kode;
    }

    protected $fillable = ['kode', 'nama', 'is_default', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'is_default' => 'boolean'];
    }
}
