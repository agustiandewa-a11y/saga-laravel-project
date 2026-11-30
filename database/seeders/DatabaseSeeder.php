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
        User::create(['nama' => 'Owner Cafe Saga', 'username' => 'owner',    'password' => 'owner123',    'peran' => 'owner',    'status' => 'aktif']);
        User::create(['nama' => 'Rina',            'username' => 'rina',     'password' => 'karyawan123', 'peran' => 'karyawan', 'status' => 'aktif']);
        User::create(['nama' => 'Bagas',           'username' => 'bagas',    'password' => 'karyawan123', 'peran' => 'karyawan', 'status' => 'aktif']);
        User::create(['nama' => 'Dimas',           'username' => 'dimas',    'password' => 'karyawan123', 'peran' => 'karyawan', 'status' => 'nonaktif']);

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
            ['Kopi Susu Aren', 'Kopi',     14000, 22000, 'tersedia'],
            ['Americano',      'Kopi',     10000, 18000, 'tersedia'],
            ['Cappuccino',     'Kopi',     15000, 25000, 'tersedia'],
            ['Caffe Latte',    'Kopi',     14000, 24000, 'tersedia'],
            ['Kopi Hitam',     'Kopi',      7000, 15000, 'tersedia'],
            ['Matcha Latte',   'Non kopi', 17000, 26000, 'habis'],
            ['Cokelat Panas',  'Non kopi', 12000, 20000, 'tersedia'],
            ['Teh Tarik',      'Non kopi',  8000, 15000, 'tersedia'],
            ['Lemon Tea',      'Non kopi',  7000, 14000, 'tersedia'],
            ['Kentang Goreng', 'Makanan',  10000, 18000, 'tersedia'],
            ['Roti Bakar',     'Makanan',   9000, 17000, 'tersedia'],
            ['Pisang Goreng',  'Makanan',   7000, 15000, 'tersedia'],
        ];
        foreach ($daftarMenu as [$nama, $kategori, $dasar, $jual, $status]) {
            DB::table('menu')->insert([
                'nama_menu'   => $nama,
                'kategori'    => $kategori,
                'harga_dasar' => $dasar,
                'harga_jual'  => $jual,
                'status'      => $status,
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