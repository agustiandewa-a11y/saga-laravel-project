<?php

namespace App\Http\Controllers;

use App\Mail\KodeOtpMail;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

class LupaSandiController extends Controller
{
    private const MENIT_BERLAKU = 10;   // kode OTP berlaku 10 menit
    private const MAKS_SALAH    = 5;    // maksimal 5 kali salah memasukkan kode
    private const JEDA_KIRIM    = 60;   // jarak minimal antar permintaan kode (detik)

    // ===== 1. Halaman isi username (dibuka dari halaman login) =====
    public function formUsername()
    {
        return view('lupa-sandi.username');
    }

    // ===== 2a. Kirim kode dari halaman login (owner belum login) =====
    public function kirimDariLogin(Request $request)
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:50'],
        ], [
            'username.required' => 'Username wajib diisi.',
        ]);

        $user = User::where('username', $data['username'])->first();

        if (! $user) {
            return back()->withErrors(['username' => 'Username tidak ditemukan.'])->onlyInput('username');
        }

        // Fitur ini hanya untuk owner. Karyawan direset oleh owner lewat Kelola Akun Karyawan.
        if ($user->peran !== 'owner') {
            return back()->withErrors(['username' => 'Karyawan yang lupa kata sandi silakan hubungi owner.'])->onlyInput('username');
        }

        return $this->kirimKode($user, 'login');
    }

    // ===== 2b. Kirim kode dari halaman Ubah Kata Sandi (owner sudah login) =====
    public function kirimDariDalam(Request $request)
    {
        return $this->kirimKode($request->user(), 'dalam');
    }

    // ===== 2c. Kirim ulang kode (tombol di halaman isi kode) =====
    public function kirimUlang(Request $request)
    {
        $user = $this->ownerDariSesi($request);
        if (! $user) {
            return $this->kembaliKeAwal();
        }

        return $this->kirimKode($user, $request->session()->get('otp_asal', 'login'));
    }

    // ===== 3. Halaman isi kode OTP =====
    public function formKode(Request $request)
    {
        $email = $request->session()->get('otp_email');
        if (! $email) {
            return $this->kembaliKeAwal();
        }

        // Sisa detik sebelum tombol "Kirim ulang kode" bisa diklik lagi (0 = sudah bisa)
        $kunci    = 'otp-kirim|' . $email;
        $sisaJeda = RateLimiter::tooManyAttempts($kunci, 1) ? RateLimiter::availableIn($kunci) : 0;

        // Batas waktu kode: waktu kode dibuat + 10 menit
        $baris         = DB::table('password_reset_tokens')->where('email', $email)->first();
        $berlakuSampai = $baris ? Carbon::parse($baris->created_at)->addMinutes(self::MENIT_BERLAKU) : null;

        return view('lupa-sandi.kode', [
            'emailSamar'    => $this->samarkan($email),
            'sisaJeda'      => $sisaJeda,
            // Contoh: "20.18". Kosong (null) kalau kode sudah dipakai atau dihapus
            'berlakuSampai' => $berlakuSampai?->format('H.i'),
            'sudahLewat'    => ! $berlakuSampai || $berlakuSampai->isPast(),
        ]);
    }

    // ===== 4. Cek kode OTP yang diketik owner =====
    public function cekKode(Request $request)
    {
        $email = $request->session()->get('otp_email');
        if (! $email) {
            return $this->kembaliKeAwal();
        }

        $request->validate([
            'kode' => ['required', 'digits:6'],
        ], [
            'kode.required' => 'Kode wajib diisi.',
            'kode.digits'   => 'Kode harus 6 angka.',
        ]);

        $baris = DB::table('password_reset_tokens')->where('email', $email)->first();

        // Kode tidak ada (sudah dipakai atau sudah dihapus)
        if (! $baris) {
            return back()->withErrors(['kode' => 'Kode tidak berlaku lagi. Klik "Kirim ulang kode".']);
        }

        // Kode sudah lewat 10 menit
        if (Carbon::parse($baris->created_at)->addMinutes(self::MENIT_BERLAKU)->isPast()) {
            $this->hapusKode($email);
            return back()->withErrors(['kode' => 'Kode sudah kedaluwarsa. Klik "Kirim ulang kode".']);
        }

        // Kode salah: tambah hitungan salah, tolak kalau sudah 5 kali
        if (! Hash::check($request->kode, $baris->token)) {
            $salah = $baris->percobaan + 1;

            if ($salah >= self::MAKS_SALAH) {
                $this->hapusKode($email);
                return back()->withErrors(['kode' => 'Kode salah 5 kali. Klik "Kirim ulang kode" untuk mendapat kode baru.']);
            }

            DB::table('password_reset_tokens')->where('email', $email)->update(['percobaan' => $salah]);
            $sisa = self::MAKS_SALAH - $salah;

            return back()->withErrors(['kode' => "Kode salah. Sisa percobaan {$sisa} kali."]);
        }

        // Kode benar: hapus kode supaya tidak bisa dipakai lagi,
        // lalu beri waktu 10 menit untuk membuat kata sandi baru
        $this->hapusKode($email);
        $request->session()->put('otp_lolos_sampai', now()->addMinutes(self::MENIT_BERLAKU)->timestamp);

        return redirect()->route('lupa.sandi');
    }

    // ===== 5. Halaman buat kata sandi baru =====
    public function formSandi(Request $request)
    {
        if (! $this->sudahLolos($request)) {
            return $this->kembaliKeAwal();
        }

        return view('lupa-sandi.sandi-baru');
    }

    // ===== 6. Simpan kata sandi baru =====
    public function simpanSandi(Request $request)
    {
        if (! $this->sudahLolos($request)) {
            return $this->kembaliKeAwal();
        }

        // Aturan sama dengan halaman Ubah Kata Sandi
        $request->validate([
            'sandi_baru' => ['required', 'string', 'min:8', 'max:100', 'regex:/[A-Za-z]/', 'regex:/[0-9]/', 'confirmed'],
        ], [
            'sandi_baru.required'  => 'Kata sandi baru wajib diisi.',
            'sandi_baru.min'       => 'Kata sandi baru minimal 8 karakter.',
            'sandi_baru.max'       => 'Kata sandi baru maksimal 100 karakter.',
            'sandi_baru.regex'     => 'Kata sandi baru harus berisi huruf dan angka.',
            'sandi_baru.confirmed' => 'Konfirmasi kata sandi baru tidak sama.',
        ]);

        $user = $this->ownerDariSesi($request);
        if (! $user) {
            return $this->kembaliKeAwal();
        }

        // Password otomatis di-hash bcrypt karena ada cast "hashed" di model User
        $user->update(['password' => $request->sandi_baru]);

        $asal = $request->session()->get('otp_asal');
        $request->session()->forget(['otp_email', 'otp_asal', 'otp_lolos_sampai']);

        // Dari halaman Ubah Kata Sandi: tetap login, kembali ke halaman itu
        if ($asal === 'dalam' && Auth::check()) {
            // Pakai data owner yang sandinya sudah baru, supaya perangkat ini tidak ikut dikeluarkan
            Auth::setUser($user);
            $request->session()->regenerate();
            return redirect()->route('owner.sandi')->with('sukses', 'Kata sandi berhasil diganti.');
        }

        // Dari halaman login: kembali ke login
        return redirect()->route('login')->with('sukses', 'Kata sandi berhasil diganti. Silakan masuk dengan kata sandi baru.');
    }

    // ================= Fungsi bantu =================

    // Membuat kode, menyimpannya (dalam bentuk acak), lalu mengirim ke email owner
    private function kirimKode(User $user, string $asal)
    {
        if (empty($user->email)) {
            return back()->withErrors(['username' => 'Akun ini belum punya email terdaftar. Hubungi pengelola sistem.']);
        }

        // Batasi: kode baru hanya bisa diminta lagi setelah 60 detik
        $kunci = 'otp-kirim|' . $user->email;
        if (RateLimiter::tooManyAttempts($kunci, 1)) {
            $detik = RateLimiter::availableIn($kunci);
            return back()->withErrors(['username' => "Kode baru bisa diminta lagi dalam {$detik} detik."]);
        }

        // Kode acak 6 angka, contoh: 482915
        $kode = (string) random_int(100000, 999999);

        // Simpan kode dalam bentuk hash (seperti password), hitungan salah mulai dari 0
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            ['token' => Hash::make($kode), 'percobaan' => 0, 'created_at' => now()]
        );

        try {
            Mail::to($user->email)->send(new KodeOtpMail($kode, $user->nama));
        } catch (\Throwable $e) {
            // Email gagal terkirim: hapus kode, catat errornya di storage/logs/laravel.log
            $this->hapusKode($user->email);
            Log::error('Gagal mengirim kode OTP: ' . $e->getMessage());

            return back()->withErrors(['username' => 'Email gagal dikirim. Periksa pengaturan email di file .env.']);
        }

        RateLimiter::hit($kunci, self::JEDA_KIRIM);

        // Simpan di sesi: email tujuan dan asal permintaan (login atau dalam)
        $request = request();
        $request->session()->put(['otp_email' => $user->email, 'otp_asal' => $asal]);
        $request->session()->forget('otp_lolos_sampai');

        return redirect()->route('lupa.kode')
            ->with('sukses', 'Kode dikirim ke ' . $this->samarkan($user->email) . '. Berlaku ' . self::MENIT_BERLAKU . ' menit.');
    }

    // Owner yang sedang mengatur ulang sandi (dicari dari email di sesi)
    private function ownerDariSesi(Request $request): ?User
    {
        $email = $request->session()->get('otp_email');

        return $email ? User::where('email', $email)->where('peran', 'owner')->first() : null;
    }

    // Sudah memasukkan kode yang benar dan belum lewat 10 menit?
    private function sudahLolos(Request $request): bool
    {
        $sampai = $request->session()->get('otp_lolos_sampai');

        return $request->session()->has('otp_email') && $sampai && now()->timestamp <= $sampai;
    }

    private function hapusKode(string $email): void
    {
        DB::table('password_reset_tokens')->where('email', $email)->delete();
    }

    // Kalau alurnya tidak lengkap, kembalikan ke halaman yang sesuai
    private function kembaliKeAwal()
    {
        if (Auth::check()) {
            return Auth::user()->peran === 'owner'
                ? redirect()->route('owner.sandi')
                : redirect()->route('karyawan.beranda');
        }

        return redirect()->route('login');
    }

    // agustiandewa@itbss.ac.id -> ag**********@itbss.ac.id
    private function samarkan(string $email): string
    {
        [$nama, $domain] = explode('@', $email, 2);

        return mb_substr($nama, 0, 2) . str_repeat('*', max(mb_strlen($nama) - 2, 3)) . '@' . $domain;
    }
}