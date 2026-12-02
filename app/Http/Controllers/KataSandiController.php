<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class KataSandiController extends Controller
{
    // ===== Tampilkan formulir ubah kata sandi =====
    public function tampil()
    {
        // Owner membuka owner/ubah-sandi, karyawan nanti membuka karyawan/ubah-sandi
        return view(auth()->user()->peran . '.ubah-sandi');
    }

    // ===== Simpan kata sandi baru =====
    public function simpan(Request $request)
    {
        $request->validate([
            // current_password = dicek apakah sama dengan password yang sedang dipakai
            'sandi_lama' => ['required', 'current_password'],
            // minimal 8 karakter, berisi huruf dan angka, beda dari yang lama, dan harus sama dengan konfirmasi
            'sandi_baru' => ['required', 'string', 'min:8', 'max:100', 'regex:/[A-Za-z]/', 'regex:/[0-9]/', 'different:sandi_lama', 'confirmed'],
        ], [
            'sandi_lama.required'         => 'Kata sandi lama wajib diisi.',
            'sandi_lama.current_password' => 'Kata sandi lama salah.',
            'sandi_baru.required'         => 'Kata sandi baru wajib diisi.',
            'sandi_baru.min'              => 'Kata sandi baru minimal 8 karakter.',
            'sandi_baru.max'              => 'Kata sandi baru maksimal 100 karakter.',
            'sandi_baru.regex'            => 'Kata sandi baru harus berisi huruf dan angka.',
            'sandi_baru.different'        => 'Kata sandi baru harus berbeda dari kata sandi lama.',
            'sandi_baru.confirmed'        => 'Konfirmasi kata sandi baru tidak sama.',
        ]);

        // Password otomatis di-hash bcrypt karena ada cast "hashed" di model User
        $request->user()->update([
            'password' => $request->sandi_baru,
        ]);

        // Buat ulang sesi supaya sesi lama tidak bisa dipakai lagi
        $request->session()->regenerate();

        return back()->with('sukses', 'Kata sandi berhasil diubah. Gunakan kata sandi baru saat login berikutnya.');
    }
}