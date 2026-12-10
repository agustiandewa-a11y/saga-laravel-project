<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    // Menampilkan halaman login
    public function tampilLogin()
    {
        return view('login');
    }

    // Memproses login: cek username, password, status, lalu arahkan sesuai peran
    public function prosesLogin(Request $request)
    {
        // 1. Validasi input: username dan password wajib diisi
        $data = $request->validate([
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Username wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        // Tautan "Lupa kata sandi?" hanya muncul kalau username yang dicoba milik owner
        $tampilLupa = $this->milikOwner($data['username']);

        // 2. Batasi percobaan login: maksimal 5 kali gagal per username dan IP (OWASP A07)
        $kunci = Str::lower($data['username']) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            $detik = RateLimiter::availableIn($kunci);
            return back()->withErrors([
                'username' => "Terlalu banyak percobaan login. Coba lagi dalam {$detik} detik.",
            ])->onlyInput('username')->with('tampil_lupa', $tampilLupa);
        }

        // 3. Cocokkan username dan password ke tabel users (password dicek dengan bcrypt)
        if (! Auth::attempt(['username' => $data['username'], 'password' => $data['password']])) {
            RateLimiter::hit($kunci, 60);   // catat 1 kali gagal, dihitung selama 60 detik
            return back()->withErrors([
                'username' => 'Username atau password salah.',
            ])->onlyInput('username')->with('tampil_lupa', $tampilLupa);
        }

        // 4. Tolak akun yang statusnya nonaktif
        if (Auth::user()->status !== 'aktif') {
            Auth::logout();
            return back()->withErrors([
                'username' => 'Akun Anda sudah tidak aktif. Hubungi owner.',
            ])->onlyInput('username');
        }

        // 5. Login berhasil: hapus catatan gagal dan buat session baru
        RateLimiter::clear($kunci);
        $request->session()->regenerate();

        // 6. Arahkan sesuai peran
        if (Auth::user()->peran === 'owner') {
            return redirect()->route('owner.dashboard');
        }
        return redirect()->route('karyawan.beranda');
    }

    // Logout: hapus session lalu kembali ke halaman login
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    // Apakah username ini milik akun owner?
    private function milikOwner(string $username): bool
    {
        return User::where('username', $username)->where('peran', 'owner')->exists();
    }
}