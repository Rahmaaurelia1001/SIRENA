<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kppn extends Model
{
    protected $fillable = ['kode', 'nama', 'is_default', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'is_default' => 'boolean'];
    }
}
