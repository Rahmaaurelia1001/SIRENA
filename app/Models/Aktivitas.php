<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Aktivitas extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'aktivitas';

    protected $fillable = ['user_id', 'aksi', 'subjek_tipe', 'subjek_id', 'keterangan', 'perubahan', 'rab_id', 'ip'];

    protected function casts(): array
    {
        return ['perubahan' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Catat aktivitas oleh pengguna yang sedang masuk. */
    public static function catat(string $aksi, string $keterangan, ?Model $subjek = null, array $perubahan = [], ?int $rabId = null): void
    {
        static::create([
            'user_id' => auth()->id(),
            'aksi' => $aksi,
            'subjek_tipe' => $subjek ? class_basename($subjek) : null,
            'subjek_id' => $subjek?->getKey(),
            'keterangan' => mb_substr($keterangan, 0, 255),
            'perubahan' => $perubahan ?: null,
            'rab_id' => $rabId,
            'ip' => request()?->ip(),
        ]);
    }
}
