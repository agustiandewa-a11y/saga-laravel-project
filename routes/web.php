<?php

use App\Http\Controllers\AkunKaryawanController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KataSandiController;
use App\Http\Controllers\KategoriController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\LupaSandiController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\PelangganController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\QrMejaController;
use App\Http\Controllers\StokController;
use App\Http\Controllers\StokKeluarController;
use App\Http\Controllers\TransaksiController;
use App\Http\Controllers\RiwayatTransaksiController;
use Illuminate\Support\Facades\Route;

// Halaman awal langsung diarahkan ke login
Route::get('/', function () {
    return redirect()->route('login');
});

// ===== Halaman pelanggan (tanpa login, dibuka lewat scan QR di meja) =====
Route::get('/meja/{kode}', [PelangganController::class, 'menu'])->name('pelanggan.menu');
Route::post('/keranjang/tambah/{menu}', [PelangganController::class, 'tambah'])->name('pelanggan.tambah');
Route::get('/keranjang', [PelangganController::class, 'keranjang'])->name('pelanggan.keranjang');
Route::post('/keranjang', [PelangganController::class, 'perbarui'])->name('pelanggan.perbarui');
// block() = permintaan dari HP yang sama diproses bergantian, supaya tombol yang terklik dobel tidak membuat dua pesanan
Route::post('/pesanan', [PelangganController::class, 'pesan'])->middleware('throttle:10,1')->block(10, 10)->name('pelanggan.pesan');
Route::get('/pesanan/{pesanan}', [PelangganController::class, 'status'])->name('pelanggan.status');
Route::get('/pesanan/{pesanan}/struk', [PelangganController::class, 'struk'])->name('pelanggan.struk');
Route::get('/riwayat', [PelangganController::class, 'riwayat'])->name('pelanggan.riwayat');

// ===== Hanya untuk yang BELUM login =====
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'tampilLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'prosesLogin'])->name('login.proses');

    // Lupa kata sandi dari halaman login (isi username owner)
    Route::get('/lupa-sandi', [LupaSandiController::class, 'formUsername'])->name('lupa.form');
    Route::post('/lupa-sandi', [LupaSandiController::class, 'kirimDariLogin'])->middleware('throttle:5,1')->name('lupa.kirim');
});

// ===== Lupa kata sandi: isi kode OTP dan buat sandi baru =====
// Dipakai dari luar (login) maupun dari dalam (Ubah Kata Sandi), dijaga lewat sesi di controller
Route::post('/lupa-sandi/kirim-ulang', [LupaSandiController::class, 'kirimUlang'])->middleware('throttle:5,1')->name('lupa.kirim.ulang');
Route::get('/lupa-sandi/kode', [LupaSandiController::class, 'formKode'])->name('lupa.kode');
Route::post('/lupa-sandi/kode', [LupaSandiController::class, 'cekKode'])->middleware('throttle:10,1')->name('lupa.cek');
Route::get('/lupa-sandi/sandi-baru', [LupaSandiController::class, 'formSandi'])->name('lupa.sandi');
Route::post('/lupa-sandi/sandi-baru', [LupaSandiController::class, 'simpanSandi'])->name('lupa.simpan');

// ===== Hanya untuk yang SUDAH login =====
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Halaman owner (harus login DAN berperan owner)
    Route::middleware('peran:owner')->prefix('owner')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('owner.dashboard');

        // Kelola Menu
        Route::get('/menu', [MenuController::class, 'index'])->name('owner.menu.index');
        Route::post('/menu', [MenuController::class, 'store'])->name('owner.menu.store');
        Route::put('/menu/{menu}', [MenuController::class, 'update'])->name('owner.menu.update');
        Route::delete('/menu/{menu}', [MenuController::class, 'destroy'])->name('owner.menu.destroy');

        // Kategori menu (dikelola dari tab Kategori di halaman Kelola Menu, tanpa menu sidebar sendiri)
        Route::post('/kategori', [KategoriController::class, 'store'])->name('owner.kategori.store');
        Route::put('/kategori/{kategori}', [KategoriController::class, 'update'])->name('owner.kategori.update');

        // Daftar Transaksi
        Route::get('/transaksi', [TransaksiController::class, 'index'])->name('owner.transaksi');

        // Laporan Keuangan
        Route::get('/laporan', [LaporanController::class, 'index'])->name('owner.laporan');

        // QR Meja
        Route::get('/qr-meja', [QrMejaController::class, 'index'])->name('owner.qr');
        Route::post('/qr-meja', [QrMejaController::class, 'store'])->name('owner.qr.tambah');
        Route::delete('/qr-meja/{meja}', [QrMejaController::class, 'destroy'])->name('owner.qr.hapus');

        // Kelola Akun Karyawan (tidak ada hapus, akun cukup dinonaktifkan)
        Route::get('/karyawan', [AkunKaryawanController::class, 'index'])->name('owner.karyawan.index');
        Route::post('/karyawan', [AkunKaryawanController::class, 'store'])->name('owner.karyawan.store');
        Route::put('/karyawan/{karyawan}', [AkunKaryawanController::class, 'update'])->name('owner.karyawan.update');

        // Kelola Stok
        Route::get('/stok', [StokController::class, 'index'])->name('owner.stok.index');
        Route::get('/stok/rekap', [StokController::class, 'rekap'])->name('owner.stok.rekap');
        Route::post('/stok', [StokController::class, 'store'])->name('owner.stok.store');
        Route::put('/stok/{stok}', [StokController::class, 'update'])->name('owner.stok.update');
        Route::delete('/stok/{stok}', [StokController::class, 'destroy'])->name('owner.stok.destroy');
        Route::post('/stok/{stok}/masuk', [StokController::class, 'masuk'])->name('owner.stok.masuk');

        // Ubah Kata Sandi
        Route::get('/ubah-sandi', [KataSandiController::class, 'tampil'])->name('owner.sandi');
        Route::put('/ubah-sandi', [KataSandiController::class, 'simpan'])->name('owner.sandi.simpan');

        // Lupa kata sandi lama (dari halaman Ubah Kata Sandi)
        Route::post('/lupa-sandi', [LupaSandiController::class, 'kirimDariDalam'])->middleware('throttle:5,1')->name('owner.lupa.kirim');
    });

    // Halaman karyawan (harus login DAN berperan karyawan)
    Route::middleware('peran:karyawan')->prefix('karyawan')->group(function () {
        // Pesanan masuk (halaman utama karyawan) dan pembayaran di kasir
        Route::get('/', [PembayaranController::class, 'index'])->name('karyawan.beranda');
        Route::get('/pesanan/{pesanan}/bayar', [PembayaranController::class, 'show'])->name('karyawan.bayar');
        Route::post('/pesanan/{pesanan}/bayar', [PembayaranController::class, 'store'])->name('karyawan.bayar.simpan');
        Route::post('/pesanan/{pesanan}/selesai', [PembayaranController::class, 'selesai'])->name('karyawan.selesai');
        Route::delete('/pesanan/{pesanan}', [PembayaranController::class, 'batalkan'])->name('karyawan.pesanan.hapus');
        Route::post('/pesanan/{pesanan}/pulihkan', [PembayaranController::class, 'pulihkan'])->name('karyawan.pesanan.pulihkan');

        Route::get('/pesanan/{pesanan}/struk', [PembayaranController::class, 'cetakStruk'])->name('karyawan.struk');

        Route::get('/riwayat', [RiwayatTransaksiController::class, 'index'])->name('karyawan.riwayat');

        // Catat stok keluar
        Route::get('/stok-keluar', [StokKeluarController::class, 'index'])->name('karyawan.stok.keluar');
        Route::post('/stok-keluar', [StokKeluarController::class, 'store'])->name('karyawan.stok.keluar.simpan');
    });
});