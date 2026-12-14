<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Nama pemesan, dicetak di struk waiter supaya pesanan tidak salah antar
        Schema::table('pesanan', function (Blueprint $table) {
            $table->string('nama_pelanggan', 50)->nullable()->after('id_meja');
        });
    }

    public function down(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            $table->dropColumn('nama_pelanggan');
        });
    }
};