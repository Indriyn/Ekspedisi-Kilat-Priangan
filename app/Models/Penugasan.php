<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Penugasan extends Model
{
    use HasFactory;

    protected $table = 'penugasan';

    protected $fillable = [
        'paket_id',
        'kurir_id',
        'admin_user_id',
        'tanggal_penugasan',
        'tanggal_selesai',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_penugasan' => 'datetime',
            'tanggal_selesai' => 'datetime',
        ];
    }

    // Relasi penugasan dengan paket
    public function paket(): BelongsTo
    {
        return $this->belongsTo(Paket::class, 'paket_id');
    }

    // Relasi penugasan dengan kurir
    public function kurir(): BelongsTo
    {
        return $this->belongsTo(Kurir::class, 'kurir_id');
    }

    // Relasi penugasan dengan Admin
    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_user_id');
    }
}