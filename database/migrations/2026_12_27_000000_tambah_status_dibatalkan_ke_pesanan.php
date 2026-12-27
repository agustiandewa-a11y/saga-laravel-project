<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            // Status baru "dibatalkan": pesanan yang gosong atau dihapus karyawan
            $table->enum('status', ['menunggu pembayaran', 'diproses', 'selesai', 'dibatalkan'])
                  ->default('menunggu pembayaran')
                  ->change();

            // Index supaya pencarian pesanan gosong tetap cepat walaupun pesanannya sudah banyak
            $table->index(['status', 'updated_at']);
        });
    }

    public function down(): void
    {
        // Pesanan yang dibatalkan dihapus dulu, karena statusnya tidak dikenal lagi
        DB::table('pesanan')->where('status', 'dibatalkan')->delete();

        Schema::table('pesanan', function (Blueprint $table) {
            $table->dropIndex(['status', 'updated_at']);
            $table->enum('status', ['menunggu pembayaran', 'diproses', 'selesai'])
                  ->default('menunggu pembayaran')
                  ->change();
        });
    }
};