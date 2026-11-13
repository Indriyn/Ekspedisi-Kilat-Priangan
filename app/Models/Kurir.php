<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kurir extends Model
{
    use HasFactory;

    protected $table = 'kurir';

    protected $fillable = [
        'user_id',
        'kode_kurir',
        'no_telepon',
        'alamat',
    ];

    // Relasi dengan akun users
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Relasi dengan riwayat penugasan
    public function penugasan(): HasMany
    {
        return $this->hasMany(Penugasan::class, 'kurir_id');
    }
}
