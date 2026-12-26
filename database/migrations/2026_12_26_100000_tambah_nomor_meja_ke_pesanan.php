<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Kolom baru: nomor meja disalin ke pesanan,
        //    supaya transaksi lama tetap tertulis "Meja 5" walaupun mejanya sudah dihapus
        Schema::table('pesanan', function (Blueprint $table) {
            $table->string('nomor_meja', 10)->nullable()->after('id_meja');
        });

        // 2. Pesanan yang sudah ada diisi nomor mejanya dari tabel meja
        foreach (DB::table('meja')->get() as $meja) {
            DB::table('pesanan')
                ->where('id_meja', $meja->id_meja)
                ->update(['nomor_meja' => $meja->nomor_meja]);
        }

        // 3. Kalau meja dihapus, id_meja di pesanan menjadi kosong (pesanannya tidak ikut terhapus)
        Schema::table('pesanan', function (Blueprint $table) {
            $table->dropForeign(['id_meja']);
        });
        Schema::table('pesanan', function (Blueprint $table) {
            $table->unsignedBigInteger('id_meja')->nullable()->change();
            $table->foreign('id_meja')->references('id_meja')->on('meja')->nullOnDelete();
        });
    }

    public function down(): void
    {
        // id_meja dibiarkan boleh kosong, karena mungkin sudah ada pesanan yang mejanya dihapus
        Schema::table('pesanan', function (Blueprint $table) {
            $table->dropForeign(['id_meja']);
            $table->dropColumn('nomor_meja');
        });
        Schema::table('pesanan', function (Blueprint $table) {
            $table->foreign('id_meja')->references('id_meja')->on('meja');
        });
    }
};