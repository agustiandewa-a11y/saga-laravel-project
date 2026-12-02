<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Stok extends Model
{
    protected $table = 'stok';

    protected $primaryKey = 'id_stok';

    protected $fillable = [
        'nama_bahan',
        'jumlah',
        'satuan',
        'batas_minimum',
    ];

    // Satu bahan punya banyak riwayat stok (masuk dan keluar)
    public function riwayat(): HasMany
    {
        return $this->hasMany(RiwayatStok::class, 'id_stok', 'id_stok');
    }

    // true kalau jumlah stok sudah sama atau di bawah batas minimum
    public function menipis(): bool
    {
        return (float) $this->jumlah <= (float) $this->batas_minimum;
    }

    // Menampilkan angka tanpa nol yang tidak perlu: 4.50 -> 4,5 dan 180.00 -> 180
    public static function angka($nilai): string
    {
        // Format Indonesia dengan 2 angka desimal, contoh: 4,50
        $teks = number_format((float) $nilai, 2, ',', '.');

        // Buang nol di belakang (4,50 -> 4,5)
        $teks = rtrim($teks, '0');

        // Buang koma yang tersisa (180, -> 180)
        $teks = rtrim($teks, ',');

        return $teks;
    }
}

