<?php

namespace App\Models;

use App\Models\Concerns\TercatatAktivitas;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use TercatatAktivitas;

    public const NAMA_AKTIVITAS = 'pengguna';

    public function labelAktivitas(): string
    {
        return $this->name;
    }

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_PIC = 'pic';
    public const ROLE_KABID = 'kabid';
    public const ROLE_PIMPINAN = 'pimpinan';

    public const ROLES = [
        self::ROLE_ADMIN => 'Admin Umper',
        self::ROLE_PIC => 'PIC Unit',
        self::ROLE_KABID => 'Kabid/Kabag',
        self::ROLE_PIMPINAN => 'Pimpinan',
    ];

    protected $fillable = [
        'name',
        'nip',
        'email',
        'password',
        'role',
        'unit_id',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $appends = ['role_label'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'notif_dibaca_at' => 'datetime',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function getRoleLabelAttribute(): string
    {
        return self::ROLES[$this->role] ?? (string) $this->role;
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }
}
