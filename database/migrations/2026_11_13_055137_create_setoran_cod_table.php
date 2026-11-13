
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('setoran_cod', function (Blueprint $table) {
            $table->id();

            $table->foreignId('paket_id')
                ->unique()
                ->constrained('paket')
                ->restrictOnDelete();

            $table->foreignId('admin_user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->unsignedBigInteger('jumlah_setoran');

            $table->timestamp('tanggal_setoran');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('setoran_cod');
    }
};