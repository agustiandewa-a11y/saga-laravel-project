<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    // Nama tabel di database (Laravel defaultnya mencari "menus")
    protected $table = 'menu';

    // Primary key sesuai ERD (bukan "id" bawaan Laravel)
    protected $primaryKey = 'id_menu';

    // Kolom yang boleh diisi lewat formulir
    protected $fillable = [
        'nama_menu',
        'kategori',
        'harga_dasar',
        'harga_jual',
        'status',
    ];
}