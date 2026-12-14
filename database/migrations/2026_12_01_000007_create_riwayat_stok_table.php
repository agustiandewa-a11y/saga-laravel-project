<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_stok', function (Blueprint $table) {
            $table->id('id_riwayat');
            $table->foreignId('id_stok')->constrained('stok', 'id_stok');
            $table->foreignId('id_user')->constrained('users', 'id_user');
            $table->enum('jenis', ['masuk', 'keluar']);
            $table->unsignedInteger('jumlah');              
            $table->dateTime('tanggal')->useCurrent();
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_stok');
    }
};