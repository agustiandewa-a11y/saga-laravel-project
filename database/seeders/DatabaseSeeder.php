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
        // Nama owner dan dua karyawan lain menyusul, sementara pakai nama contoh.
        User::create(['nama' => 'ravi faiqz', 'username' => 'owner',     'password' => 'owner123',    'peran' => 'owner',    'status' => 'aktif']);
        User::create(['nama' => 'Yufita',          'username' => 'yufita',    'password' => 'karyawan123', 'peran' => 'karyawan', 'status' => 'aktif']);
        User::create(['nama' => 'Karyawan 2',      'username' => 'karyawan2', 'password' => 'karyawan123', 'peran' => 'karyawan', 'status' => 'aktif']);
        User::create(['nama' => 'Akun Uji Nonaktif','username' => 'nonaktif', 'password' => 'karyawan123', 'peran' => 'karyawan', 'status' => 'nonaktif']);

        // ===== 2. Meja 1 sampai 8 =====
        for ($i = 1; $i <= 8; $i++) {
            DB::table('meja')->insert([
                'nomor_meja' => (string) $i,
                'kode_qr'    => 'MEJA-' . str_pad($i, 2, '0', STR_PAD_LEFT),
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ]);
        }

        // ===== 3. Menu (harga dasar dan harga jual) =====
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
                'nama_menu'   => $nama,
                'kategori'    => $kategori,
                'harga_dasar' => $harga,   // sementara = harga jual
                'harga_jual'  => $harga,
                'status'      => 'tersedia',
                'created_at'  => $sekarang,
                'updated_at'  => $sekarang,
            ]);
        }

        // ===== 4. Stok bahan baku =====
        $daftarStok = [
            ['Biji kopi arabika', 4.5, 'kg',    2],
            ['Susu UHT',          3,   'liter', 5],
            ['Gula aren',         2500,'gram',  1000],
            ['Bubuk cokelat',     0.4, 'kg',    1],
            ['Cup plastik',       180, 'pcs',   100],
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