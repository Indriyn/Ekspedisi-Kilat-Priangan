
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paket', function (Blueprint $table) {
            $table->id();

            // Data pengirim
            $table->foreignId('pelanggan_id')
                ->constrained('pelanggan')
                ->restrictOnDelete();

            // Nomor resi
            $table->string('nomor_resi', 30)->unique();

            // Data penerima
            $table->string('nama_penerima');
            $table->string('no_telepon_penerima', 20);

            // Tujuan pengiriman
            $table->string('kota_tujuan');
            $table->text('alamat_tujuan');

            // Zona tarif
            $table->foreignId('zona_id')
                ->nullable()
                ->constrained('zona')
                ->restrictOnDelete();

            $table->boolean('zona_manual')->default(false);

            // Berat paket
            $table->decimal('berat_aktual', 8, 2);
            $table->unsignedInteger('berat_tagih');

            // Jenis layanan
            $table->string('jenis_layanan', 20);

            // Snapshot tarif dan ongkir
            $table->unsignedBigInteger('tarif_per_kg_snapshot');
            $table->unsignedBigInteger('ongkir');

            // Informasi COD
            $table->boolean('is_cod')->default(false);
            $table->unsignedBigInteger('nilai_cod')->nullable();
            $table->unsignedBigInteger('biaya_cod')->default(0);

            // Informasi kegagalan pengiriman
            $table->unsignedTinyInteger('jumlah_gagal')->default(0);

            // Status paket
            $table->string('status_paket', 30)->default('Diterima');

            // Tanggal paket masuk
            $table->date('tanggal_masuk');

            $table->timestamps();

            $table->index(['status_paket', 'tanggal_masuk']);
            $table->index(['zona_id', 'tanggal_masuk']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paket');
    }
};