<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailPesanan extends Model
{
    // Nama tabel di database
    protected $table = 'detail_pesanan';

    // Kunci utama tabel
    protected $primaryKey = 'id_detail';

    // Kolom yang boleh diisi
    // harga_dasar dan harga_jual DISALIN dari menu saat pesanan dibuat,
    // supaya laporan lama tidak berubah kalau owner mengganti harga menu
    protected $fillable = [
        'id_pesanan',
        'id_menu',
        'jumlah',
        'harga_dasar',
        'harga_jual',
        'catatan',
    ];

    // Relasi: baris detail ini milik SATU pesanan
    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'id_pesanan', 'id_pesanan');
    }

    // Relasi: baris detail ini berisi SATU menu
    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class, 'id_menu', 'id_menu');
    }
}