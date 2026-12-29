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

    // Kategori yang isinya bukan menu sendiri, melainkan tambahan di pop up (contoh: Extra Shot)
    public const KATEGORI_TAMBAHAN = 'Add Ons';

    // Isi pilihan di pop up pelanggan. "awal" = pilihan yang sudah terpilih saat pop up dibuka
    public const PILIHAN = [
        'suhu'  => ['judul' => 'Suhu',              'isi' => ['Ice', 'Hot'], 'awal' => 'Ice'],
        'manis' => ['judul' => 'Tingkat kemanisan', 'isi' => ['Less Sweet', 'Normal Sweet', 'Extra Sweet', 'No Sweet'], 'awal' => 'Normal Sweet'],
        'es'    => ['judul' => 'Es batu',           'isi' => ['Less Ice', 'Normal Ice', 'No Ice'], 'awal' => 'Normal Ice'],
    ];

    // Relasi: setiap menu MILIK satu kategori
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'id_kategori', 'id_kategori');
    }

    // Kelompok pilihan yang berlaku untuk menu ini, contoh: ['suhu', 'manis', 'es'].
    // Kemanisan dan es mengikuti centang di kategorinya (diatur owner di Kelola Menu, tab Kategori).
    // Suhu mengikuti nama menu yang bertanda (Ice/Hot)
    public function kelompokPilihan(): array
    {
        $kelompok = [];

        if (str_contains($this->nama_menu, 'Ice/Hot')) {
            $kelompok[] = 'suhu';
        }
        if ($this->kategori?->pilihan_manis) {
            $kelompok[] = 'manis';
        }
        if ($this->kategori?->pilihan_es) {
            $kelompok[] = 'es';
        }

        return $kelompok;
    }

    // Apakah menu ini boleh diberi tambahan (Extra Shot)?
    public function bolehTambahan(): bool
    {
        return (bool) $this->kategori?->pilihan_tambahan;
    }

    // Apakah menu ini sendiri adalah tambahan (ada di kategori Add Ons)?
    public function adalahTambahan(): bool
    {
        return (bool) $this->kategori?->adalahTambahan();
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