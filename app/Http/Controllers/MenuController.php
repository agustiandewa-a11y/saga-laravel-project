<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Menu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MenuController extends Controller
{
    // Jumlah menu per halaman (permintaan dosen)
    private const PER_HALAMAN = 10;

    // ===== READ: tampilkan daftar menu, 10 per halaman =====
    public function index(Request $request)
    {
        // with('kategori') = sekalian ambil data kategori setiap menu (lewat relasi di model Menu)
        $daftarMenu = Menu::with('kategori')->orderBy('id_menu')->paginate(self::PER_HALAMAN);

        // Kalau halaman yang dibuka sudah kosong (misalnya menu terakhir di halaman itu dihapus),
        // pindahkan ke halaman terakhir yang masih ada isinya
        if ($daftarMenu->isEmpty() && $daftarMenu->currentPage() > 1) {
            return redirect()->route('owner.menu.index', ['page' => $daftarMenu->lastPage()]);
        }

        return view('owner.menu', [
            'daftarMenu' => $daftarMenu,
            // Daftar kategori untuk pilihan di formulir, diambil dari tabel kategori
            'daftarKategori' => Kategori::orderBy('id_kategori')->get(),
        ]);
    }

    // ===== CREATE: simpan menu baru =====
    public function store(Request $request)
    {
        $data = $this->validasi($request);

        // Simpan kategori baru (kalau ada) dan menu sekaligus
        DB::transaction(function () use ($data) {
            Menu::create($this->siapkanKategori($data));
        });

        // Pindah ke halaman terakhir supaya menu baru langsung terlihat
        $halamanTerakhir = (int) ceil(Menu::count() / self::PER_HALAMAN);

        return redirect()
            ->route('owner.menu.index', ['page' => $halamanTerakhir])
            ->with('sukses', 'Menu berhasil ditambahkan.');
    }

    // ===== UPDATE: simpan perubahan menu =====
    public function update(Request $request, Menu $menu)
    {
        $data = $this->validasi($request, $menu->id_menu);

        DB::transaction(function () use ($menu, $data) {
            $menu->update($this->siapkanKategori($data));
        });

        return back()->with('sukses', 'Perubahan menu berhasil disimpan.');
    }

    // ===== DELETE: hapus menu =====
    public function destroy(Menu $menu)
    {
        // Menu yang sudah pernah dipesan tidak boleh dihapus,
        // karena datanya dipakai di riwayat pesanan dan laporan keuangan
        $pernahDipesan = DB::table('detail_pesanan')
            ->where('id_menu', $menu->id_menu)
            ->exists();

        if ($pernahDipesan) {
            return back()->with('gagal', "Menu {$menu->nama_menu} sudah pernah dipesan, jadi tidak bisa dihapus. Ubah statusnya menjadi Habis saja.");
        }

        $menu->delete();

        return back()->with('sukses', 'Menu berhasil dihapus.');
    }

    // Aturan pengecekan isi formulir (dipakai saat tambah dan edit)
    private function validasi(Request $request, ?int $idMenu = null): array
    {
        $aturan = [
            'nama_menu'     => ['required', 'string', 'max:100', Rule::unique('menu', 'nama_menu')->ignore($idMenu, 'id_menu')],
            'id_kategori'   => ['required'],
            'kategori_baru' => ['nullable', 'string', 'max:100'],
            'harga_dasar'   => ['required', 'integer', 'min:0', 'max:99999999'],
            'harga_jual'    => ['required', 'integer', 'min:0', 'max:99999999'],
            'status'        => ['required', Rule::in(['tersedia', 'habis'])],
        ];

        if ($request->input('id_kategori') === 'baru') {
            // Owner memilih "+ Tambah kategori baru": nama kategori wajib diisi dan belum boleh ada
            $aturan['kategori_baru'] = ['required', 'string', 'max:100', Rule::unique('kategori', 'nama_kategori')];
        } else {
            // Owner memilih kategori yang sudah ada: nomornya harus benar-benar ada di tabel kategori
            $aturan['id_kategori'][] = Rule::exists('kategori', 'id_kategori');
        }

        return $request->validate($aturan, [
            'nama_menu.required'     => 'Nama menu wajib diisi.',
            'nama_menu.max'          => 'Nama menu maksimal 100 karakter.',
            'nama_menu.unique'       => 'Nama menu itu sudah ada.',
            'id_kategori.required'   => 'Pilih kategori menu.',
            'id_kategori.exists'     => 'Kategori yang dipilih tidak ditemukan.',
            'kategori_baru.required' => 'Tulis nama kategori baru.',
            'kategori_baru.max'      => 'Nama kategori maksimal 100 karakter.',
            'kategori_baru.unique'   => 'Kategori itu sudah ada. Pilih saja dari daftar kategori.',
            'harga_dasar.required'   => 'Harga dasar wajib diisi.',
            'harga_dasar.integer'    => 'Harga dasar harus berupa angka bulat.',
            'harga_dasar.min'        => 'Harga dasar tidak boleh kurang dari 0.',
            'harga_dasar.max'        => 'Harga dasar terlalu besar.',
            'harga_jual.required'    => 'Harga jual wajib diisi.',
            'harga_jual.integer'     => 'Harga jual harus berupa angka bulat.',
            'harga_jual.min'         => 'Harga jual tidak boleh kurang dari 0.',
            'harga_jual.max'         => 'Harga jual terlalu besar.',
            'status.required'        => 'Pilih status menu.',
            'status.in'              => 'Status hanya boleh Tersedia atau Habis.',
        ]);
    }

    // Kalau owner menulis kategori baru: simpan dulu ke tabel kategori, lalu pakai nomornya untuk menu
    private function siapkanKategori(array $data): array
    {
        if ($data['id_kategori'] === 'baru') {
            $kategori = Kategori::create(['nama_kategori' => trim($data['kategori_baru'])]);
            $data['id_kategori'] = $kategori->id_kategori;
        }

        unset($data['kategori_baru']);   // kolom ini tidak ada di tabel menu

        return $data;
    }
}