<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Zona extends Model
{
    use HasFactory;

    protected $table = 'zona';

    protected $fillable = [
        'nama_zona',
        'keterangan',
    ];

    // Relasi zona dengan tarif
    public function tarif(): HasMany
    {
        return $this->hasMany(Tarif::class, 'zona_id');
    }

    // Relasi zona dengan paket
    public function paket(): HasMany
    {
        return $this->hasMany(Paket::class, 'zona_id');
    }
}
