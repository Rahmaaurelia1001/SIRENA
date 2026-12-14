<?php

namespace App\Models;

use App\Models\Concerns\TercatatAktivitas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Unit extends Model
{
    use TercatatAktivitas;

    public const NAMA_AKTIVITAS = 'unit';

    public function labelAktivitas(): string
    {
        return $this->label();
    }

    protected $fillable = ['kode', 'nama', 'jenis', 'parent_id', 'approver_unit_id', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Unit::class, 'parent_id');
    }

    public function approverUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'approver_unit_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** Unit kerja yang RAB-nya disetujui oleh pejabat di unit $penyetujuId. */
    public function scopeBinaan(Builder $q, ?int $penyetujuId): Builder
    {
        return $q->where('jenis', 'unit')
            ->where(fn ($q) => $q->where('approver_unit_id', $penyetujuId)
                ->orWhere(fn ($q) => $q->whereNull('approver_unit_id')->where('parent_id', $penyetujuId)));
    }

    /** Unit induk yang menyetujui RAB unit ini (Kabid/Kabag-nya). */
    public function approvingUnit(): ?Unit
    {
        return $this->approverUnit ?? $this->parent;
    }

    public function label(): string
    {
        return $this->kode ? "{$this->kode} - {$this->nama}" : $this->nama;
    }
}
