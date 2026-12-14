<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RabLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['rab_id', 'user_id', 'aksi', 'dari', 'ke', 'catatan', 'total'];

    protected function casts(): array
    {
        return ['total' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function rab(): BelongsTo
    {
        return $this->belongsTo(Rab::class);
    }
}
