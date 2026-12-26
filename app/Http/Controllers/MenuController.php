<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Menu;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class MenuController extends Controller
{
    // Jumlah data per halaman (permintaan dosen)
    private const PER_HALAMAN = 10;

    // ===== READ: tampilkan daftar menu, 10 per halaman (bisa dicari) =====
    public function index(Request $request)
    {
        // Tab yang sedang dibuka: "menu" (default) atau "kategori"
        $tab = $request->query('tab') === 'kategori' ? 'kategori' : 'menu';

        // Kata kunci dari kotak "Cari menu" (kosong = tampilkan semua menu)
        $cari = mb_substr(trim((string) $request->query('cari', '')), 0, 100);

        // with('kategori') = sekalian ambil data kategori setiap menu (lewat relasi di model Menu)
        $daftarMenu = Menu::with('kategori')
            // when() = filter ini hanya dipakai kalau owner mengetik sesuatu
            ->when($cari !== '', function ($query) use ($cari) {
                $query->where('nama_menu', 'like', '%' . $cari . '%');
            })
            ->orderBy('id_menu')
            ->paginate(self::PER_HALAMAN)
            ->withQueryString();

        // Kalau halaman yang dibuka sudah kosong (misalnya menu terakhir di halaman itu dihapus),
        // pindahkan ke halaman terakhir yang masih ada isinya
        if ($daftarMenu->isEmpty() && $daftarMenu->currentPage() > 1) {
            return redirect()->route('owner.menu.index', [
                'page' => $daftarMenu->lastPage(),
                'cari' => $cari !== '' ? $cari : null,
            ]);
        }

        // Tab Kategori: 10 kategori per halaman (pindah halaman lewat ?halaman_kategori=)
        $halamanKategori = Kategori::withCount('menu')
            ->orderBy('id_kategori')
            ->paginate(self::PER_HALAMAN, ['*'], 'halaman_kategori')
            ->withQueryString();

        return view('owner.menu', [
            'tab'             => $tab,
            'cari'            => $cari,
            'daftarMenu'      => $daftarMenu,
            'halamanKategori' => $halamanKategori,
            // Semua kategori: dipakai di pilihan kategori pada formulir menu
            'daftarKategori'  => Kategori::orderBy('id_kategori')->get(),
        ]);
    }

    // ===== CREATE: simpan menu baru =====
    public function store(Request $request)
    {
        $data = $this->validasi($request);

        // Foto tidak disimpan di database, yang disimpan hanya lokasi filenya
        $isian = Arr::except($data, ['foto', 'hapus_foto']);

        // Kalau owner memilih foto, simpan ke storage/app/public/menu dengan nama acak
        if ($request->hasFile('foto')) {
            $isian['foto'] = $request->file('foto')->store('menu', 'public');
        }

        Menu::create($isian);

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

        $isian = Arr::except($data, ['foto', 'hapus_foto']);

        if ($request->hasFile('foto')) {
            // Foto baru dipilih: foto lama dibuang, foto baru disimpan
            $this->hapusFileFoto($menu);
            $isian['foto'] = $request->file('foto')->store('menu', 'public');
        } elseif ($request->boolean('hapus_foto')) {
            // Owner mencentang "Hapus foto": menu kembali tanpa foto unggahan
            $this->hapusFileFoto($menu);
            $isian['foto'] = null;
        }

        $menu->update($isian);

        // back() = kembali ke halaman sebelumnya, termasuk hasil pencariannya
        return back()->with('sukses', 'Perubahan menu berhasil disimpan.');
    }

    // ===== DELETE: hapus menu =====
    // Menu benar-benar dihapus dari tabel menu.
    // Pesanan lama tetap aman: nama dan harga menu sudah tersalin di detail_pesanan,
    // dan id_menu di pesanan lama otomatis dikosongkan oleh database (nullOnDelete).
    public function destroy(Menu $menu)
    {
        $nama = $menu->nama_menu;

        // File fotonya ikut dibuang supaya tidak menumpuk di folder storage
        $this->hapusFileFoto($menu);
        $menu->delete();

        return back()->with('sukses', "Menu {$nama} berhasil dihapus. Riwayat transaksi dan laporan yang memuat menu ini tetap tersimpan.");
    }

    // Aturan pengecekan isi formulir (dipakai saat tambah dan edit)
    private function validasi(Request $request, ?int $idMenu = null): array
    {
        return $request->validate([
            'nama_menu'   => ['required', 'string', 'max:100', Rule::unique('menu', 'nama_menu')->ignore($idMenu, 'id_menu')],
            // Kategori yang dipilih harus benar-benar ada di tabel kategori
            'id_kategori' => ['required', Rule::exists('kategori', 'id_kategori')],
            'harga_dasar' => ['required', 'integer', 'min:0', 'max:99999999'],
            'harga_jual'  => ['required', 'integer', 'min:0', 'max:99999999'],
            'status'      => ['required', Rule::in(['tersedia', 'habis'])],
            // Foto boleh kosong. Kalau diisi: harus gambar jpg/png/webp, maksimal 2 MB
            'foto'        => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hapus_foto'  => ['nullable', 'boolean'],
        ], [
            'nama_menu.required'   => 'Nama menu wajib diisi.',
            'nama_menu.max'        => 'Nama menu maksimal 100 karakter.',
            'nama_menu.unique'     => 'Nama menu itu sudah ada.',
            'id_kategori.required' => 'Pilih kategori menu.',
            'id_kategori.exists'   => 'Kategori yang dipilih tidak ditemukan.',
            'harga_dasar.required' => 'Harga dasar wajib diisi.',
            'harga_dasar.integer'  => 'Harga dasar harus berupa angka bulat.',
            'harga_dasar.min'      => 'Harga dasar tidak boleh kurang dari 0.',
            'harga_dasar.max'      => 'Harga dasar terlalu besar.',
            'harga_jual.required'  => 'Harga jual wajib diisi.',
            'harga_jual.integer'   => 'Harga jual harus berupa angka bulat.',
            'harga_jual.min'       => 'Harga jual tidak boleh kurang dari 0.',
            'harga_jual.max'       => 'Harga jual terlalu besar.',
            'status.required'      => 'Pilih status menu.',
            'status.in'            => 'Status hanya boleh Tersedia atau Habis.',
            'foto.image'           => 'File foto harus berupa gambar.',
            'foto.mimes'           => 'Foto harus berformat JPG, PNG, atau WEBP.',
            'foto.max'             => 'Ukuran foto maksimal 2 MB.',
            'foto.uploaded'        => 'Foto gagal diunggah. Coba foto yang ukurannya lebih kecil.',
        ]);
    }

    // Membuang file foto unggahan milik menu ini (kalau ada)
    private function hapusFileFoto(Menu $menu): void
    {
        if ($menu->foto) {
            Storage::disk('public')->delete($menu->foto);
        }
    }
}