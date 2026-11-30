<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id('id_pembayaran');
            $table->foreignId('id_pesanan')->unique()->constrained('pesanan', 'id_pesanan');
            $table->foreignId('id_user')->constrained('users', 'id_user');
            $table->enum('metode', ['tunai', 'QRIS']);
            $table->decimal('nominal', 10, 2);
            $table->decimal('kembalian', 10, 2)->default(0);
            $table->dateTime('waktu_bayar')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};