<?php

use App\Http\Controllers\AkunKaryawanController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\KataSandiController;
use App\Http\Controllers\KategoriController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\PelangganController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\QrMejaController;
use App\Http\Controllers\StokController;
use App\Http\Controllers\StokKeluarController;
use App\Http\Controllers\TransaksiController;
use App\Models\Stok;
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
Route::post('/pesanan', [PelangganController::class, 'pesan'])->middleware('throttle:10,1')->name('pelanggan.pesan');
Route::get('/pesanan/{pesanan}', [PelangganController::class, 'status'])->name('pelanggan.status');
Route::get('/pesanan/{pesanan}/struk', [PelangganController::class, 'struk'])->name('pelanggan.struk');
Route::get('/riwayat', [PelangganController::class, 'riwayat'])->name('pelanggan.riwayat');

// ===== Hanya untuk yang BELUM login =====
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'tampilLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'prosesLogin'])->name('login.proses');
});

// ===== Hanya untuk yang SUDAH login =====
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Halaman owner (harus login DAN berperan owner)
    Route::middleware('peran:owner')->prefix('owner')->group(function () {
        Route::get('/dashboard', function () {
            // 5 bahan yang paling mendekati batas minimum ditampilkan paling atas
            $daftarStok = Stok::all()
                ->sortBy(fn ($stok) => $stok->batas_minimum > 0 ? $stok->jumlah / $stok->batas_minimum : PHP_INT_MAX)
                ->take(5);

            return view('owner.dashboard', ['daftarStok' => $daftarStok]);
        })->name('owner.dashboard');

        // Kelola Menu
        Route::get('/menu', [MenuController::class, 'index'])->name('owner.menu.index');
        Route::post('/menu', [MenuController::class, 'store'])->name('owner.menu.store');
        Route::put('/menu/{menu}', [MenuController::class, 'update'])->name('owner.menu.update');
        Route::delete('/menu/{menu}', [MenuController::class, 'destroy'])->name('owner.menu.destroy');

        // Kategori menu (dikelola dari tab Kategori di halaman Kelola Menu, tanpa menu sidebar sendiri)
        Route::post('/kategori', [KategoriController::class, 'store'])->name('owner.kategori.store');
        Route::put('/kategori/{kategori}', [KategoriController::class, 'update'])->name('owner.kategori.update');
        Route::delete('/kategori/{kategori}', [KategoriController::class, 'destroy'])->name('owner.kategori.destroy');
                // Daftar Transaksi
        Route::get('/transaksi', [TransaksiController::class, 'index'])->name('owner.transaksi');

        // Laporan Keuangan
        Route::get('/laporan', [LaporanController::class, 'index'])->name('owner.laporan');

                // QR Meja
        Route::get('/qr-meja', [QrMejaController::class, 'index'])->name('owner.qr');
        
        // Kelola Akun Karyawan (tidak ada hapus, akun cukup dinonaktifkan)
        Route::get('/karyawan', [AkunKaryawanController::class, 'index'])->name('owner.karyawan.index');
        Route::post('/karyawan', [AkunKaryawanController::class, 'store'])->name('owner.karyawan.store');
        Route::put('/karyawan/{karyawan}', [AkunKaryawanController::class, 'update'])->name('owner.karyawan.update');

        // Kelola Stok
        Route::get('/stok', [StokController::class, 'index'])->name('owner.stok.index');
        Route::post('/stok', [StokController::class, 'store'])->name('owner.stok.store');
        Route::put('/stok/{stok}', [StokController::class, 'update'])->name('owner.stok.update');
        Route::delete('/stok/{stok}', [StokController::class, 'destroy'])->name('owner.stok.destroy');
        Route::post('/stok/{stok}/masuk', [StokController::class, 'masuk'])->name('owner.stok.masuk');

        // Ubah Kata Sandi
        Route::get('/ubah-sandi', [KataSandiController::class, 'tampil'])->name('owner.sandi');
        Route::put('/ubah-sandi', [KataSandiController::class, 'simpan'])->name('owner.sandi.simpan');
    });

      // Halaman karyawan (harus login DAN berperan karyawan)
    Route::middleware('peran:karyawan')->prefix('karyawan')->group(function () {
        // Pesanan masuk (halaman utama karyawan) dan pembayaran di kasir
        Route::get('/', [PembayaranController::class, 'index'])->name('karyawan.beranda');
        Route::get('/pesanan/{pesanan}/bayar', [PembayaranController::class, 'show'])->name('karyawan.bayar');
        Route::post('/pesanan/{pesanan}/bayar', [PembayaranController::class, 'store'])->name('karyawan.bayar.simpan');
        Route::post('/pesanan/{pesanan}/selesai', [PembayaranController::class, 'selesai'])->name('karyawan.selesai');
    });

        // Halaman karyawan (harus login DAN berperan karyawan)
    Route::middleware('peran:karyawan')->prefix('karyawan')->group(function () {
        // Pesanan masuk (halaman utama karyawan) dan pembayaran di kasir
        Route::get('/', [PembayaranController::class, 'index'])->name('karyawan.beranda');
        Route::get('/pesanan/{pesanan}/bayar', [PembayaranController::class, 'show'])->name('karyawan.bayar');
        Route::post('/pesanan/{pesanan}/bayar', [PembayaranController::class, 'store'])->name('karyawan.bayar.simpan');
        Route::post('/pesanan/{pesanan}/selesai', [PembayaranController::class, 'selesai'])->name('karyawan.selesai');

        // Catat stok keluar
        Route::get('/stok-keluar', [StokKeluarController::class, 'index'])->name('karyawan.stok.keluar');
        Route::post('/stok-keluar', [StokKeluarController::class, 'store'])->name('karyawan.stok.keluar.simpan');
    });
});