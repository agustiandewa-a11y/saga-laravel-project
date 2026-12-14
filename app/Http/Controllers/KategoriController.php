<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KategoriController extends Controller
{
    // ===== CREATE: tambah kategori =====
    // Dipakai oleh dua tempat:
    // 1. tab Kategori (formulir biasa, halaman dimuat ulang)
    // 2. tombol + di formulir menu (dikirim lewat JavaScript, jawabannya berupa JSON)
    // Kategori baru selalu berstatus "ditampilkan"
    public function store(Request $request)
    {
        $data = $this->validasi($request);

        $kategori = Kategori::create([
            'nama_kategori' => $data['nama_kategori'],
            'status'        => 'ditampilkan',
        ]);

        // Kalau dikirim dari tombol + (JavaScript), kirim balik data kategori yang baru
        if ($request->expectsJson()) {
            return response()->json([
                'id_kategori'   => $kategori->id_kategori,
                'nama_kategori' => $kategori->nama_kategori,
            ], 201);
        }

        return redirect()
            ->route('owner.menu.index', ['tab' => 'kategori'])
            ->with('sukses', 'Kategori berhasil ditambahkan.');
    }

    // ===== UPDATE: ganti nama dan status kategori =====
    public function update(Request $request, Kategori $kategori)
    {
        $data = $this->validasi($request, $kategori->id_kategori);

        // Kalau status tidak dikirim, status lama dipertahankan
        $statusBaru = $data['status_kategori'] ?? $kategori->status;

        $kategori->update([
            'nama_kategori' => $data['nama_kategori'],
            'status'        => $statusBaru,
        ]);

        $pesan = $statusBaru === 'disembunyikan'
            ? "Kategori {$kategori->nama_kategori} disembunyikan. Semua menunya tidak tampil di halaman pelanggan."
            : 'Kategori berhasil diperbarui.';

        return redirect()
            ->route('owner.menu.index', ['tab' => 'kategori'])
            ->with('sukses', $pesan);
    }

    // Catatan: fungsi hapus kategori sengaja tidak ada.
    // Kategori yang tidak dijual lagi cukup disembunyikan, supaya riwayat
    // pesanan, struk, dan laporan keuangan yang memakai menunya tetap utuh.

    // Aturan pengecekan isian kategori (error disimpan di "kantong" kategori,
    // supaya tidak tertukar dengan error formulir menu)
    private function validasi(Request $request, ?int $idKategori = null): array
    {
        return $request->validateWithBag('kategori', [
            'nama_kategori'   => ['required', 'string', 'max:100', Rule::unique('kategori', 'nama_kategori')->ignore($idKategori, 'id_kategori')],
            'status_kategori' => ['nullable', Rule::in(['ditampilkan', 'disembunyikan'])],
        ], [
            'nama_kategori.required' => 'Nama kategori wajib diisi.',
            'nama_kategori.max'      => 'Nama kategori maksimal 100 karakter.',
            'nama_kategori.unique'   => 'Kategori itu sudah ada.',
            'status_kategori.in'     => 'Status kategori tidak dikenali.',
        ]);
    }
}