<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'users';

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

    // Relasi akun dengan profil kurir
    public function kurir(): HasOne
    {
        return $this->hasOne(Kurir::class, 'user_id');
    }

    // Relasi user sebagai pembuat tarif
    public function tarifDibuat(): HasMany
    {
        return $this->hasMany(Tarif::class, 'created_by');
    }

    // Relasi user sebagai pelaku perubahan status
    public function riwayatStatus(): HasMany
    {
        return $this->hasMany(RiwayatStatus::class, 'actor_user_id');
    }

    // Relasi user sebagai Admin pemberi penugasan
    public function penugasanDibuat(): HasMany
    {
        return $this->hasMany(Penugasan::class, 'admin_user_id');
    }

    // Relasi user sebagai Admin penerima setoran COD
    public function setoranCodDiterima(): HasMany
    {
        return $this->hasMany(SetoranCod::class, 'admin_user_id');
    }
}
