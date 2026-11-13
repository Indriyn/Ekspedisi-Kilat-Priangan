
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_tracking_sequences', function (Blueprint $table) {
            $table->id();

            $table->date('tanggal')->unique();
            $table->unsignedInteger('nomor_terakhir')->default(0);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_tracking_sequences');
    }
};