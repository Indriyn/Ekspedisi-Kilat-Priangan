<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
        'force_change_password',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'force_change_password' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function kurir(): HasOne
    {
        return $this->hasOne(Kurir::class);
    }

    public function tarifDibuat(): HasMany
    {
        return $this->hasMany(Tarif::class, 'created_by');
    }

    public function riwayatStatus(): HasMany
    {
        return $this->hasMany(RiwayatStatus::class, 'actor_user_id');
    }

    public function penugasanDibuat(): HasMany
    {
        return $this->hasMany(Penugasan::class, 'admin_user_id');
    }

    public function setoranCodDiterima(): HasMany
    {
        return $this->hasMany(SetoranCod::class, 'admin_user_id');
    }
}
