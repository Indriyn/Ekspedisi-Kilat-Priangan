<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SetoranCod extends Model
{
    use HasFactory;

    protected $table = 'setoran_cod';

    protected $fillable = [
        'paket_id',
        'admin_user_id',
        'jumlah_setoran',
        'tanggal_setoran',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_setoran' => 'integer',
            'tanggal_setoran' => 'datetime',
        ];
    }

    // Relasi setoran dengan paket
    public function paket(): BelongsTo
    {
        return $this->belongsTo(Paket::class, 'paket_id');
    }

    // Relasi setoran dengan Admin penerima
    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_user_id');
    }
}