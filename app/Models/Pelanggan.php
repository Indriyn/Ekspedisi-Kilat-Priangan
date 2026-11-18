<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pelanggan extends Model
{
    use HasFactory;

    protected $table = 'pelanggan';

    protected $fillable = [
        'nama_pelanggan',
        'no_telepon',
        'alamat',
        'kota',
    ];

    public function paket(): HasMany
    {
        return $this->hasMany(Paket::class, 'pelanggan_id');
    }
}
