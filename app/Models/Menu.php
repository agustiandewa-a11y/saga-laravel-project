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

    // Pilihan yang muncul untuk setiap kategori. Kategori yang tidak ditulis di sini
    // (Manual Brew, Kopi 1 Liter, Lainnya) hanya punya catatan dan jumlah.
    // Pilihan suhu tidak ditulis di sini, karena mengikuti nama menu yang bertanda (Ice/Hot)
    private const PILIHAN_KATEGORI = [
        'Signature'      => ['manis', 'es', 'tambahan'],
        'Espresso Based' => ['manis', 'es', 'tambahan'],
        'Non Coffee'     => ['manis', 'es'],
        'Mocktails'      => ['manis', 'es'],
    ];

    // Relasi: setiap menu MILIK satu kategori
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'id_kategori', 'id_kategori');
    }

    // Kelompok pilihan yang berlaku untuk menu ini, contoh: ['suhu', 'manis', 'es']
    public function kelompokPilihan(): array
    {
        $kelompok = array_diff($this->aturanKategori(), ['tambahan']);

        if (str_contains($this->nama_menu, 'Ice/Hot')) {
            array_unshift($kelompok, 'suhu');
        }

        return array_values($kelompok);
    }

    // Apakah menu ini boleh diberi tambahan (Extra Shot)?
    public function bolehTambahan(): bool
    {
        return in_array('tambahan', $this->aturanKategori(), true);
    }

    // Apakah menu ini sendiri adalah tambahan (ada di kategori Add Ons)?
    public function adalahTambahan(): bool
    {
        return $this->kategori?->nama_kategori === self::KATEGORI_TAMBAHAN;
    }

    private function aturanKategori(): array
    {
        return self::PILIHAN_KATEGORI[$this->kategori?->nama_kategori] ?? [];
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