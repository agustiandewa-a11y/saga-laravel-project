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
        'foto',
        'harga_dasar',
        'harga_jual',
        'status',
    ];

    // Relasi: setiap menu MILIK satu kategori
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'id_kategori', 'id_kategori');
    }

    // Alamat foto menu untuk ditampilkan di halaman:
    // 1. Foto yang diunggah owner (kolom foto, disimpan di storage/app/public/menu)
    // 2. Kalau belum ada, foto bawaan di public/Aset yang namanya sama dengan nama menu
    // 3. Kalau dua-duanya tidak ada: null (halaman menampilkan kotak kosong)
    public function urlFoto(): ?string
    {
        if ($this->foto) {
            return asset('storage/' . $this->foto);
        }

        $fotoBawaan = 'Aset/' . str_replace('/', '-', $this->nama_menu) . '.png';

        return file_exists(public_path($fotoBawaan)) ? asset($fotoBawaan) : null;
    }
}