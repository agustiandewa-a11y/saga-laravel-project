<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detail_pesanan', function (Blueprint $table) {
            $table->id('id_detail');
            $table->foreignId('id_pesanan')->constrained('pesanan', 'id_pesanan')->cascadeOnDelete();
            $table->foreignId('id_menu')->constrained('menu', 'id_menu');
            $table->integer('jumlah');
            $table->decimal('harga_dasar', 10, 2);   // disalin dari menu saat pesanan dibuat
            $table->decimal('harga_jual', 10, 2);    // disalin dari menu saat pesanan dibuat
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_pesanan');
    }
};