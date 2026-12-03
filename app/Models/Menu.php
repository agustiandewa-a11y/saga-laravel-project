<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Menu extends Model
{
    // Nama tabel di database
    protected $table = 'menu';

    // Kunci utama tabel
    protected $primaryKey = 'id_menu';

    // Kolom yang boleh diisi lewat formulir
    protected $fillable = [
        'id_kategori',
        'nama_menu',
        'harga_dasar',
        'harga_jual',
        'status',
    ];

    // Relasi: setiap menu MILIK satu kategori
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'id_kategori', 'id_kategori');
    }
}