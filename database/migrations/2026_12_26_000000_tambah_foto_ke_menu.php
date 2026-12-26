<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Menambah kolom foto ke tabel menu.
    // Isinya lokasi file foto, contoh: menu/abc123.jpg (file aslinya ada di storage/app/public/menu).
    // Boleh kosong: menu tanpa foto memakai foto bawaan di folder public/Aset kalau ada.
    public function up(): void
    {
        Schema::table('menu', function (Blueprint $table) {
            $table->string('foto', 255)->nullable()->after('nama_menu');
        });
    }

    // Dijalankan saat migration dibatalkan: kolom foto dihapus lagi
    public function down(): void
    {
        Schema::table('menu', function (Blueprint $table) {
            $table->dropColumn('foto');
        });
    }
};