<?php

namespace App\Models;

use App\Models\Concerns\TercatatAktivitas;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaguVersi extends Model
{
    use TercatatAktivitas;

    public const NAMA_AKTIVITAS = 'versi pagu';

    /** Urutan tahap pagu (alur baku penganggaran). */
    public const TAHAP = [
        'kebutuhan' => 'Pagu Kebutuhan',
        'indikatif' => 'Pagu Indikatif',
        'anggaran' => 'Pagu Anggaran',
        'alokasi' => 'Pagu Alokasi',
    ];

    protected $fillable = ['tahun_anggaran_id', 'tahap', 'nomor', 'label', 'alasan', 'pagu_batas', 'status', 'sumber_versi_id', 'dibuat_oleh', 'ditetapkan_at'];

    protected $appends = ['tahap_label'];

    protected function casts(): array
    {
        return ['pagu_batas' => 'integer', 'ditetapkan_at' => 'datetime'];
    }

    public function labelAktivitas(): string
    {
        return (self::TAHAP[$this->tahap] ?? $this->tahap).' '.$this->label;
    }

    public function getTahapLabelAttribute(): string
    {
        return self::TAHAP[$this->tahap] ?? (string) $this->tahap;
    }

    public function items(): HasMany
    {
        return $this->hasMany(PaguItem::class);
    }

    public function tahunAnggaran(): BelongsTo
    {
        return $this->belongsTo(TahunAnggaran::class);
    }

    public function sumber(): BelongsTo
    {
        return $this->belongsTo(PaguVersi::class, 'sumber_versi_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public static function tahapSebelum(string $tahap): ?string
    {
        $k = array_keys(self::TAHAP);

        return $k[array_search($tahap, $k, true) - 1] ?? null;
    }

    public static function tahapSesudah(string $tahap): ?string
    {
        $k = array_keys(self::TAHAP);

        return $k[array_search($tahap, $k, true) + 1] ?? null;
    }

    /** Versi terakhir sebuah tahap pada tahun anggaran. */
    public static function terakhir(int $taId, string $tahap): ?self
    {
        return static::where('tahun_anggaran_id', $taId)->where('tahap', $tahap)->orderByDesc('nomor')->first();
    }
}
