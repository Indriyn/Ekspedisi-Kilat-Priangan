<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Paket extends Model
{
    use HasFactory;

    protected $table = 'paket';

    protected $fillable = [
        'pelanggan_id',
        'nomor_resi',
        'nama_penerima',
        'no_telepon_penerima',
        'kota_tujuan',
        'alamat_tujuan',
        'zona_id',
        'zona_manual',
        'berat_aktual',
        'berat_tagih',
        'jenis_layanan',
        'tarif_per_kg_snapshot',
        'ongkir',
        'is_cod',
        'nilai_cod',
        'biaya_cod',
        'jumlah_gagal',
        'perlu_verifikasi',
        'status_paket',
        'tanggal_masuk',
    ];

    protected function casts(): array
    {
        return [
            'berat_aktual' => 'decimal:2',
            'berat_tagih' => 'decimal:2',
            'tarif_per_kg_snapshot' => 'integer',
            'ongkir' => 'integer',
            'is_cod' => 'boolean',
            'nilai_cod' => 'integer',
            'biaya_cod' => 'integer',
            'zona_manual' => 'boolean',
            'perlu_verifikasi' => 'boolean',
            'tanggal_masuk' => 'date',
        ];
    }

    // Relasi paket dengan pelanggan
    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(Pelanggan::class, 'pelanggan_id');
    }

    // Relasi paket dengan zona
    public function zona(): BelongsTo
    {
        return $this->belongsTo(Zona::class, 'zona_id');
    }

    // Relasi paket dengan riwayat status
    public function riwayatStatus(): HasMany
    {
        return $this->hasMany(
            RiwayatStatus::class,
            'paket_id'
        );
    }

    // Relasi paket dengan riwayat penugasan
    public function penugasan(): HasMany
    {
        return $this->hasMany(
            Penugasan::class,
            'paket_id'
        );
    }

    // Mengambil penugasan terakhir untuk mengetahui kurir yang menangani paket.
    public function penugasanTerakhir(): HasOne
    {
        return $this->hasOne(Penugasan::class, 'paket_id')->latestOfMany('id');
    }

    // Relasi paket dengan setoran COD
    public function setoranCod(): HasOne
    {
        return $this->hasOne(
            SetoranCod::class,
            'paket_id'
        );
    }
}