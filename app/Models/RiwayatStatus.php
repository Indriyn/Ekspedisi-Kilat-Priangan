<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatStatus extends Model
{
    protected $table = 'riwayat_status';

    // Tabel hanya menggunakan created_at, tanpa updated_at.
    public $timestamps = false;

    protected $fillable = [
        'paket_id',
        'actor_user_id',
        'status',
        'catatan',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    // Relasi riwayat dengan paket.
    public function paket(): BelongsTo
    {
        return $this->belongsTo(Paket::class, 'paket_id');
    }

    // Relasi riwayat dengan user yang melakukan perubahan.
    public function aktor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}