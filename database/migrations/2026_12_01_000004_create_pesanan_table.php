<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesanan', function (Blueprint $table) {
            $table->id('id_pesanan');
            $table->foreignId('id_meja')->constrained('meja', 'id_meja');
            $table->dateTime('waktu_pesan')->useCurrent();
            $table->decimal('total', 10, 2);
            $table->enum('status', ['menunggu pembayaran', 'diproses', 'selesai'])
                  ->default('menunggu pembayaran');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesanan');
    }
};