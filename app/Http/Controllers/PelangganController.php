<?php

namespace App\Http\Controllers;

use App\Models\Meja;
use App\Models\Menu;

class PelangganController extends Controller
{
    // ===== Halaman menu yang terbuka setelah pelanggan scan QR di meja =====
    public function menu(string $kode)
    {
        // Cari meja dari kode di QR (contoh: MEJA-01). Kalau kodenya tidak ada, tampil 404.
        $meja = Meja::where('kode_qr', $kode)->firstOrFail();

        // Simpan meja di session, supaya keranjang dan pesanan nanti tahu ini meja berapa
        session(['meja' => [
            'id'    => $meja->id_meja,
            'nomor' => $meja->nomor_meja,
            'kode'  => $meja->kode_qr,
        ]]);

        // Semua menu, dikelompokkan per kategori (urutan mengikuti urutan input)
        $daftarMenu = Menu::orderBy('id_menu')->get()->groupBy('kategori');

        return view('pelanggan.menu', [
            'meja'       => $meja,
            'daftarMenu' => $daftarMenu,
        ]);
    }
}