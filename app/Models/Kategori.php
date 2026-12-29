<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kategori extends Model
{
    // Nama tabel di database
    protected $table = 'kategori';

    // Kunci utama tabel
    protected $primaryKey = 'id_kategori';

    // Kolom yang boleh diisi lewat formulir
    protected $fillable = [
        'nama_kategori',
        'status',
        'pilihan_manis',
        'pilihan_es',
        'pilihan_tambahan',
    ];

    // Kolom centang dibaca sebagai true / false
    protected $casts = [
        'pilihan_manis'    => 'boolean',
        'pilihan_es'       => 'boolean',
        'pilihan_tambahan' => 'boolean',
    ];

    // Relasi: satu kategori punya BANYAK menu
    public function menu(): HasMany
    {
        return $this->hasMany(Menu::class, 'id_kategori', 'id_kategori');
    }

    // Apakah ini kategori Add Ons? Isinya bukan menu sendiri, melainkan tambahan di pop up.
    // Namanya tidak boleh diganti, karena program mengenali kategori ini dari namanya
    public function adalahTambahan(): bool
    {
        return $this->nama_kategori === Menu::KATEGORI_TAMBAHAN;
    }

    // Penyaring: hanya kategori yang ditampilkan ke pelanggan
    // Cara pakai: Kategori::ditampilkan()->get()
    public function scopeDitampilkan(Builder $query): Builder
    {
        return $query->where('status', 'ditampilkan');
    }
}