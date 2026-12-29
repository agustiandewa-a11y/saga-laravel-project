<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Tiga kolom centang: pilihan apa saja yang muncul di pop up pelanggan untuk kategori ini
    public function up(): void
    {
        Schema::table('kategori', function (Blueprint $table) {
            $table->boolean('pilihan_manis')->default(false)->after('status');
            $table->boolean('pilihan_es')->default(false)->after('pilihan_manis');
            $table->boolean('pilihan_tambahan')->default(false)->after('pilihan_es');
        });

        // Kategori yang sudah ada langsung dicentang sesuai aturan yang dipakai sebelumnya
        DB::table('kategori')
            ->whereIn('nama_kategori', ['Signature', 'Espresso Based', 'Non Coffee', 'Mocktails'])
            ->update(['pilihan_manis' => true, 'pilihan_es' => true]);

        DB::table('kategori')
            ->whereIn('nama_kategori', ['Signature', 'Espresso Based'])
            ->update(['pilihan_tambahan' => true]);
    }

    public function down(): void
    {
        Schema::table('kategori', function (Blueprint $table) {
            $table->dropColumn(['pilihan_manis', 'pilihan_es', 'pilihan_tambahan']);
        });
    }
};