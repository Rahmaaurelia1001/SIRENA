<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Unit extends Model
{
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
