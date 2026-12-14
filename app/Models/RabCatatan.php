<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RabCatatan extends Model
{
    protected $fillable = ['rab_id', 'rab_rincian_id', 'user_id', 'isi', 'selesai_at', 'selesai_oleh'];

    protected function casts(): array
    {
        return ['selesai_at' => 'datetime'];
    }

    public function rab(): BelongsTo
    {
        return $this->belongsTo(Rab::class);
    }

    public function rincian(): BelongsTo
    {
        return $this->belongsTo(RabRincian::class, 'rab_rincian_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function penyelesai(): BelongsTo
    {
        return $this->belongsTo(User::class, 'selesai_oleh');
    }
}
