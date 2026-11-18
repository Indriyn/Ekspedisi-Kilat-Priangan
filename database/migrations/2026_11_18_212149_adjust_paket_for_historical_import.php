<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('paket', function (Blueprint $table) {
            $table->text('alamat_tujuan')->nullable()->change();

            $table->decimal('berat_aktual', 8, 2)
                ->nullable()
                ->change();

            $table->unsignedInteger('berat_tagih')
                ->nullable()
                ->change();

            $table->unsignedBigInteger('tarif_per_kg_snapshot')
                ->nullable()
                ->change();

            $table->unsignedBigInteger('ongkir')
                ->nullable()
                ->change();

            $table->boolean('perlu_verifikasi')
                ->default(false)
                ->after('jumlah_gagal');
        });
    }

    public function down(): void
    {
        Schema::table('paket', function (Blueprint $table) {
            $table->dropColumn('perlu_verifikasi');
        });
    }
};
