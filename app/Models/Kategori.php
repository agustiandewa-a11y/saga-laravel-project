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
    ];

    // Relasi: satu kategori punya BANYAK menu
    public function menu(): HasMany
    {
        return $this->hasMany(Menu::class, 'id_kategori', 'id_kategori');
    }

    // Penyaring: hanya kategori yang ditampilkan ke pelanggan
    // Cara pakai: Kategori::ditampilkan()->get()
    public function scopeDitampilkan(Builder $query): Builder
    {
        return $query->where('status', 'ditampilkan');
    }
}