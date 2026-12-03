<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AkunKaryawanController extends Controller
{
    private const PER_HALAMAN = 10;

    // ===== READ: daftar akun karyawan (owner tidak ikut ditampilkan) =====
    public function index()
    {
        $daftarKaryawan = User::where('peran', 'karyawan')
            ->orderBy('id_user')
            ->paginate(self::PER_HALAMAN);

        if ($daftarKaryawan->isEmpty() && $daftarKaryawan->currentPage() > 1) {
            return redirect()->route('owner.karyawan.index', ['page' => $daftarKaryawan->lastPage()]);
        }

        return view('owner.karyawan', ['daftarKaryawan' => $daftarKaryawan]);
    }

    // ===== CREATE: tambah akun karyawan baru =====
    public function store(Request $request)
    {
        $data = $this->validasi($request, null);

        User::create([
            'nama'     => $data['nama'],
            'username' => $data['username'],
            'password' => $data['sandi'],     // otomatis di-hash bcrypt oleh model User
            'peran'    => 'karyawan',         // selalu karyawan, tidak bisa diubah dari formulir
            'status'   => $data['status'],
        ]);

        $halamanTerakhir = (int) ceil(User::where('peran', 'karyawan')->count() / self::PER_HALAMAN);

        return redirect()
            ->route('owner.karyawan.index', ['page' => $halamanTerakhir])
            ->with('sukses', 'Akun karyawan berhasil ditambahkan.');
    }

    // ===== UPDATE: ubah data, status, atau reset kata sandi karyawan =====
    public function update(Request $request, User $karyawan)
    {
        // Pastikan yang diubah memang akun karyawan, bukan akun owner
        abort_if($karyawan->peran !== 'karyawan', 404);

        $data = $this->validasi($request, $karyawan->id_user);

        $karyawan->nama     = $data['nama'];
        $karyawan->username = $data['username'];
        $karyawan->status   = $data['status'];

        // Kata sandi hanya diganti kalau kolomnya diisi
        if (! empty($data['sandi'])) {
            $karyawan->password = $data['sandi'];
        }

        $karyawan->save();

        return back()->with('sukses', 'Data akun karyawan berhasil disimpan.');
    }

    // Aturan pengecekan isian (tambah: kata sandi wajib, edit: boleh kosong)
    private function validasi(Request $request, ?int $idUser): array
    {
        $aturanSandi = $idUser === null ? ['required'] : ['nullable'];

        return $request->validate([
            'nama'     => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-z0-9_.]+$/', Rule::unique('users', 'username')->ignore($idUser, 'id_user')],
            'sandi'    => array_merge($aturanSandi, ['string', 'min:8', 'max:100', 'regex:/[A-Za-z]/', 'regex:/[0-9]/']),
            'status'   => ['required', Rule::in(['aktif', 'nonaktif'])],
        ], [
            'nama.required'     => 'Nama karyawan wajib diisi.',
            'nama.max'          => 'Nama maksimal 100 karakter.',
            'username.required' => 'Username wajib diisi.',
            'username.min'      => 'Username minimal 3 karakter.',
            'username.max'      => 'Username maksimal 50 karakter.',
            'username.regex'    => 'Username hanya boleh huruf kecil, angka, titik, atau garis bawah, tanpa spasi.',
            'username.unique'   => 'Username itu sudah dipakai akun lain.',
            'sandi.required'    => 'Kata sandi awal wajib diisi.',
            'sandi.min'         => 'Kata sandi minimal 8 karakter.',
            'sandi.max'         => 'Kata sandi maksimal 100 karakter.',
            'sandi.regex'       => 'Kata sandi harus berisi huruf dan angka.',
            'status.required'   => 'Pilih status akun.',
            'status.in'         => 'Status hanya boleh Aktif atau Nonaktif.',
        ]);
    }
} // aku gila //