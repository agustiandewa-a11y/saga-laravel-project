<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $sekarang = now();

        // ===== 1. Akun (password otomatis di-hash bcrypt oleh model User) =====
        // Password ini hanya untuk testing. Setelah login, ganti lewat menu Ubah Kata Sandi.
        // Email owner dipakai untuk menerima kode OTP lupa kata sandi
        // (sementara memakai email anggota kelompok, ganti dengan email owner asli).
        User::create(['nama' => 'Ravi Faiqz',    'username' => 'owner',     'email' => 'agustiandewa@itbss.ac.id', 'password' => 'owner123',    'peran' => 'owner',    'status' => 'aktif']);
        User::create(['nama' => 'Yufita',        'username' => 'yufita',    'password' => 'karyawan123', 'peran' => 'karyawan', 'status' => 'aktif']);
        User::create(['nama' => 'Karyawan 2',    'username' => 'karyawan2', 'password' => 'karyawan123', 'peran' => 'karyawan', 'status' => 'aktif']);
        User::create(['nama' => 'Akun Nonaktif', 'username' => 'nonaktif',  'password' => 'karyawan123', 'peran' => 'karyawan', 'status' => 'nonaktif']);

        // ===== 2. Meja 1 sampai 8 =====
        for ($i = 1; $i <= 8; $i++) {
            DB::table('meja')->insert([
                'nomor_meja' => (string) $i,
                'kode_qr'    => 'MEJA-' . str_pad($i, 2, '0', STR_PAD_LEFT),
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ]);
        }

        // ===== 3. Kategori menu (diisi sebelum menu, karena menu menunjuk ke sini) =====
        $daftarKategori = [
            'Signature',
            'Espresso Based',
            'Manual Brew',
            'Kopi 1 Liter',
            'Non Coffee',
            'Mocktails',
            'Add Ons',
            'Lainnya',
        ];

        // Pilihan yang muncul di pop up pelanggan (bisa diubah owner di Kelola Menu, tab Kategori)
        $punyaManisDanEs = ['Signature', 'Espresso Based', 'Non Coffee', 'Mocktails'];
        $punyaTambahan   = ['Signature', 'Espresso Based'];

        // Kamus nama kategori -> nomor id, contoh: ['Signature' => 1, 'Espresso Based' => 2, ...]
        $idKategori = [];

        foreach ($daftarKategori as $namaKategori) {
            $idKategori[$namaKategori] = DB::table('kategori')->insertGetId([
                'nama_kategori'    => $namaKategori,
                'pilihan_manis'    => in_array($namaKategori, $punyaManisDanEs),
                'pilihan_es'       => in_array($namaKategori, $punyaManisDanEs),
                'pilihan_tambahan' => in_array($namaKategori, $punyaTambahan),
                'created_at'       => $sekarang,
                'updated_at'       => $sekarang,
            ], 'id_kategori');
        }

        // ===== 4. Menu asli Cafe Saga =====
        // Harga dasar SEMENTARA diperkirakan 80% dari harga jual,
        // karena data modal belum ada. Ganti setelah data harga dasar didapat.
        // Nama yang memuat (Ice/Hot) otomatis punya pilihan suhu di pop up pelanggan.
        $daftarMenu = [
            // [nama menu, kategori, harga jual]
            ['Kopi Saga',            'Signature',      25000],
            ['Kopi Keju',            'Signature',      27000],
            ['Kopi Banana Tiramisu', 'Signature',      26000],
            ['Americano (Ice/Hot)',  'Espresso Based', 27000],
            ['Cafe Latte (Ice/Hot)', 'Espresso Based', 28000],
            ['Milky Conhielo',       'Espresso Based', 27000],
            ['Japanese',             'Manual Brew',    28000],
            ['V60',                  'Manual Brew',    28000],
            ['Kopi Saga 1 Liter',    'Kopi 1 Liter',  105000],
            ['Matcha (Ice/Hot)',     'Non Coffee',     26000],
            ['Matcha Berry',         'Non Coffee',     27000],
            ['Chocolate (Ice/Hot)',  'Non Coffee',     26000],
            ['Choco Cheese',         'Non Coffee',     28000],
            ['Aroema',               'Mocktails',      27000],
            ['Magenta',              'Mocktails',      26000],
            ['Nano-Nano',            'Mocktails',      26000],
            ['Mont Blanc',           'Mocktails',      28000],
            ['Extra Shot',           'Add Ons',         7000],
            ['Air Mineral',          'Lainnya',        10000],
            ['Es Batu',              'Lainnya',         3000],
        ];

        foreach ($daftarMenu as [$nama, $kategori, $harga]) {
            DB::table('menu')->insert([
                'id_kategori' => $idKategori[$kategori],   // nama kategori diterjemahkan jadi nomor id
                'nama_menu'   => $nama,
                'harga_dasar' => round($harga * 0.8, -3),  // perkiraan: 80% dari harga jual
                'harga_jual'  => $harga,
                'status'      => 'tersedia',
                'created_at'  => $sekarang,
                'updated_at'  => $sekarang,
            ]);
        }

        // ===== 5. Stok bahan baku (masih data contoh, ganti dengan data asli) =====
        // Semua angka bulat (stok dicatat per kemasan/satuan utuh)
        $daftarStok = [
            // [nama bahan, jumlah, satuan, batas minimum]
            ['Biji kopi arabika', 5,    'kg',    2],
            ['Susu UHT',          5,    'liter', 5],
            ['Gula aren',         5,    'kg',    5],
            ['Bubuk cokelat',     5,    'kg',    5],
            ['Cup plastik',       200,  'pcs',   100],
        ];

        foreach ($daftarStok as [$nama, $jumlah, $satuan, $minimum]) {
            DB::table('stok')->insert([
                'nama_bahan'    => $nama,
                'jumlah'        => $jumlah,
                'satuan'        => $satuan,
                'batas_minimum' => $minimum,
                'created_at'    => $sekarang,
                'updated_at'    => $sekarang,
            ]);
        }
    }
}