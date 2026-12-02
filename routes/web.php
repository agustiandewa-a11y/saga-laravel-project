<?php

use App\Http\Controllers\AkunKaryawanController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\KataSandiController;
use App\Http\Controllers\MenuController;
use Illuminate\Support\Facades\Route;

// Halaman awal langsung diarahkan ke login
Route::get('/', function () {
    return redirect()->route('login');
});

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
            return view('owner.dashboard');
        })->name('owner.dashboard');

        // Kelola Menu
        Route::get('/menu', [MenuController::class, 'index'])->name('owner.menu.index');
        Route::post('/menu', [MenuController::class, 'store'])->name('owner.menu.store');
        Route::put('/menu/{menu}', [MenuController::class, 'update'])->name('owner.menu.update');
        Route::delete('/menu/{menu}', [MenuController::class, 'destroy'])->name('owner.menu.destroy');

        // Kelola Akun Karyawan (tidak ada hapus, akun cukup dinonaktifkan)
        Route::get('/karyawan', [AkunKaryawanController::class, 'index'])->name('owner.karyawan.index');
        Route::post('/karyawan', [AkunKaryawanController::class, 'store'])->name('owner.karyawan.store');
        Route::put('/karyawan/{karyawan}', [AkunKaryawanController::class, 'update'])->name('owner.karyawan.update');

        // Ubah Kata Sandi
        Route::get('/ubah-sandi', [KataSandiController::class, 'tampil'])->name('owner.sandi');
        Route::put('/ubah-sandi', [KataSandiController::class, 'simpan'])->name('owner.sandi.simpan');
    });

    // Halaman karyawan (sementara, dibuat lengkap nanti)
    Route::middleware('peran:karyawan')->prefix('karyawan')->group(function () {
        Route::get('/', function () {
            return view('karyawan.beranda');
        })->name('karyawan.beranda');
    });
});