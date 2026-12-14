<?php

namespace App\Models;

use App\Models\Concerns\TercatatAktivitas;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rab extends Model
{
    use TercatatAktivitas;

    public const NAMA_AKTIVITAS = 'RAB';

    protected array $abaikanAktivitas = ['total', 'status'];

    public function labelAktivitas(): string
    {
        return 'sub komponen '.($this->subKomponen?->kode ?? '').' '.($this->subKomponen?->uraian ?? '');
    }

    public function rabIdAktivitas(): ?int
    {
        return $this->id;
    }

    /** Siklus status RAB (alur kerja aplikasi). */
    public const STATUS = [
        'draft' => 'Draft',
        'diajukan' => 'Diajukan',
        'dikembalikan' => 'Dikembalikan',
        'disetujui' => 'Disetujui atasan',
        'diterima' => 'Diterima Umper',
    ];

    /** BR-06: PIC hanya bisa mengubah RAB berstatus ini. */
    public const BISA_DIEDIT = ['draft', 'dikembalikan'];

    protected $fillable = ['tahun_anggaran_id', 'sub_komponen_id', 'unit_id', 'volume', 'satuan', 'status', 'total', 'created_by', 'updated_by'];

    protected $appends = ['status_label'];

    protected function casts(): array
    {
        return ['volume' => 'float', 'total' => 'integer'];
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS[$this->status] ?? (string) $this->status;
    }

    public function subKomponen(): BelongsTo
    {
        return $this->belongsTo(KodeAnggaran::class, 'sub_komponen_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function tahunAnggaran(): BelongsTo
    {
        return $this->belongsTo(TahunAnggaran::class);
    }

    public function rincians(): HasMany
    {
        return $this->hasMany(RabRincian::class)->orderBy('urutan')->orderBy('id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(RabLog::class)->latest('id');
    }

    public function catatans(): HasMany
    {
        return $this->hasMany(RabCatatan::class)->latest('id');
    }

    public function lampirans(): HasMany
    {
        return $this->hasMany(RabLampiran::class)->latest('id');
    }

    public function bisaDiedit(): bool
    {
        return in_array($this->status, self::BISA_DIEDIT, true);
    }
}
