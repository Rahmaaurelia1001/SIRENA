<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class RabLampiran extends Model
{
    protected $fillable = ['rab_id', 'user_id', 'nama', 'path', 'ukuran', 'mime'];

    protected static function booted(): void
    {
        static::deleted(fn (RabLampiran $l) => Storage::disk('local')->delete($l->path));
    }

    public function rab(): BelongsTo
    {
        return $this->belongsTo(Rab::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
