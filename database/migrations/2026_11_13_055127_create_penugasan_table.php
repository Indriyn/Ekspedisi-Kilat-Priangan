
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penugasan', function (Blueprint $table) {
            $table->id();

            $table->foreignId('paket_id')
                ->constrained('paket')
                ->restrictOnDelete();

            $table->foreignId('kurir_id')
                ->constrained('kurir')
                ->restrictOnDelete();

            $table->foreignId('admin_user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('tanggal_penugasan');
            $table->timestamp('tanggal_selesai')->nullable();

            $table->timestamps();

            $table->index(['kurir_id', 'tanggal_selesai']);
            $table->index(['paket_id', 'tanggal_selesai']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penugasan');
    }
};