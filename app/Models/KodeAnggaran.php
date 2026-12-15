<?php

namespace App\Models;

use App\Models\Concerns\TercatatAktivitas;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KodeAnggaran extends Model
{
    use TercatatAktivitas;

    public const NAMA_AKTIVITAS = 'kode anggaran';

    public function labelAktivitas(): string
    {
        return "{$this->kode} {$this->uraian}";
    }

    /** Urutan level pohon kode RKA-K/L (struktur baku, bukan data). */
    public const LEVELS = [
        'program' => 'Program',
        'kegiatan' => 'Kegiatan',
        'kro' => 'KRO',
        'ro' => 'RO',
        'komponen' => 'Komponen',
        'sub_komponen' => 'Sub Komponen',
    ];

    protected $fillable = ['tahun_anggaran_id', 'parent_id', 'level', 'kode', 'uraian', 'satuan', 'unit_id', 'sifat', 'urutan', 'is_active', 'dibuat_oleh'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(KodeAnggaran::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(KodeAnggaran::class, 'parent_id')->orderBy('urutan');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public static function levelSesudah(?string $level): ?string
    {
        $keys = array_keys(self::LEVELS);
        if ($level === null) {
            return $keys[0];
        }
        $i = array_search($level, $keys, true);

        return $keys[$i + 1] ?? null;
    }

    /** Rantai induk dari Program sampai kode ini. */
    public function jalur(): array
    {
        $chain = [];
        $node = $this;
        while ($node) {
            array_unshift($chain, $node);
            $node = $node->parent;
        }

        return $chain;
    }
}
