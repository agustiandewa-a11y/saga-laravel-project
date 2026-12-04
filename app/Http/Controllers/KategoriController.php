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
    public function store(Request $request)
    {
        $data = $this->validasi($request);

        $kategori = Kategori::create($data);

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

    // ===== UPDATE: ganti nama kategori =====
    public function update(Request $request, Kategori $kategori)
    {
        $data = $this->validasi($request, $kategori->id_kategori);

        $kategori->update($data);

        return redirect()
            ->route('owner.menu.index', ['tab' => 'kategori'])
            ->with('sukses', 'Nama kategori berhasil diubah.');
    }

    // ===== DELETE: hapus kategori (hanya kalau belum dipakai menu) =====
    public function destroy(Kategori $kategori)
    {
        if ($kategori->menu()->exists()) {
            return redirect()
                ->route('owner.menu.index', ['tab' => 'kategori'])
                ->with('gagal', "Kategori {$kategori->nama_kategori} masih dipakai menu, jadi tidak bisa dihapus. Pindahkan dulu menunya ke kategori lain.");
        }

        $kategori->delete();

        return redirect()
            ->route('owner.menu.index', ['tab' => 'kategori'])
            ->with('sukses', 'Kategori berhasil dihapus.');
    }

    // Aturan pengecekan nama kategori (error disimpan di "kantong" kategori,
    // supaya tidak tertukar dengan error formulir menu)
    private function validasi(Request $request, ?int $idKategori = null): array
    {
        return $request->validateWithBag('kategori', [
            'nama_kategori' => ['required', 'string', 'max:100', Rule::unique('kategori', 'nama_kategori')->ignore($idKategori, 'id_kategori')],
        ], [
            'nama_kategori.required' => 'Nama kategori wajib diisi.',
            'nama_kategori.max'      => 'Nama kategori maksimal 100 karakter.',
            'nama_kategori.unique'   => 'Kategori itu sudah ada.',
        ]);
    }
}
