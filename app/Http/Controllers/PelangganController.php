<?php

namespace App\Http\Controllers;

use App\Models\Meja;
use App\Models\Menu;
use Illuminate\Http\Request;

class PelangganController extends Controller
{
    // Batas jumlah satu menu dalam sekali pesan
    private const MAKS_JUMLAH = 20;

    // ===== Halaman menu yang terbuka setelah pelanggan scan QR di meja =====
    public function menu(string $kode)
    {
        // Cari meja dari kode di QR (contoh: MEJA-01). Kalau kodenya tidak ada, tampil 404.
        $meja = Meja::where('kode_qr', $kode)->firstOrFail();

        // Simpan meja di session, supaya keranjang dan pesanan nanti tahu ini meja berapa
        session(['meja' => [
            'id'    => $meja->id_meja,
            'nomor' => $meja->nomor_meja,
            'kode'  => $meja->kode_qr,
        ]]);

        // Semua menu beserta kategorinya, dikelompokkan per nama kategori
        $daftarMenu = Menu::with('kategori')
            ->orderBy('id_kategori')
            ->orderBy('id_menu')
            ->get()
            ->groupBy(fn ($menu) => $menu->kategori->nama_kategori);

        return view('pelanggan.menu', [
            'meja'       => $meja,
            'daftarMenu' => $daftarMenu,
            'keranjang'  => session('keranjang', []),
            'ringkasan'  => $this->ringkasan(),
        ]);
    }

    // ===== Tambah 1 porsi menu ke keranjang =====
    public function tambah(Menu $menu)
    {
        $this->wajibScanMeja();

        // Menu yang habis tidak bisa ditambahkan
        if ($menu->status !== 'tersedia') {
            return back()->with('gagal', "{$menu->nama_menu} sedang habis.");
        }

        $keranjang = session('keranjang', []);
        $jumlahSekarang = $keranjang[$menu->id_menu]['jumlah'] ?? 0;

        if ($jumlahSekarang >= self::MAKS_JUMLAH) {
            return back()->with('gagal', 'Maksimal ' . self::MAKS_JUMLAH . ' porsi untuk satu menu.');
        }

        $keranjang[$menu->id_menu] = [
            'jumlah'  => $jumlahSekarang + 1,
            'catatan' => $keranjang[$menu->id_menu]['catatan'] ?? '',
        ];
        session(['keranjang' => $keranjang]);

        // Kembali ke posisi menu tadi, bukan ke paling atas halaman
        return redirect()->to(url()->previous() . '#menu-' . $menu->id_menu)
            ->with('sukses', "{$menu->nama_menu} masuk keranjang.");
    }

    // ===== Halaman keranjang =====
    public function keranjang()
    {
        $this->wajibScanMeja();

        return view('pelanggan.keranjang', ['ringkasan' => $this->ringkasan()]);
    }

    // ===== Simpan perubahan jumlah dan catatan di keranjang =====
    public function perbarui(Request $request)
    {
        $this->wajibScanMeja();

        $request->validate([
            'jumlah'    => ['required', 'array'],
            'jumlah.*'  => ['required', 'integer', 'min:0', 'max:' . self::MAKS_JUMLAH],
            'catatan'   => ['nullable', 'array'],
            'catatan.*' => ['nullable', 'string', 'max:100'],
        ], [
            'jumlah.*.integer' => 'Jumlah harus berupa angka bulat.',
            'jumlah.*.min'     => 'Jumlah tidak boleh kurang dari 0.',
            'jumlah.*.max'     => 'Maksimal ' . self::MAKS_JUMLAH . ' porsi untuk satu menu.',
            'catatan.*.max'    => 'Catatan maksimal 100 karakter.',
        ]);

        $keranjang = session('keranjang', []);

        // Hanya menu yang memang ada di keranjang yang diproses
        foreach ($keranjang as $idMenu => $isi) {
            $jumlahBaru = (int) $request->input("jumlah.$idMenu", $isi['jumlah']);

            if ($jumlahBaru <= 0) {
                unset($keranjang[$idMenu]);      // jumlah 0 = dihapus dari keranjang
                continue;
            }

            $keranjang[$idMenu] = [
                'jumlah'  => $jumlahBaru,
                'catatan' => trim((string) $request->input("catatan.$idMenu", $isi['catatan'])),
            ];
        }

        session(['keranjang' => $keranjang]);

        return redirect()->route('pelanggan.keranjang')->with('sukses', 'Keranjang diperbarui.');
    }

    // Isi keranjang lengkap dengan nama dan harga terbaru dari database
    private function ringkasan(): array
    {
        $keranjang = session('keranjang', []);
        $daftarMenu = Menu::whereIn('id_menu', array_keys($keranjang))->get()->keyBy('id_menu');

        $item = [];
        $totalPorsi = 0;
        $totalHarga = 0;

        foreach ($keranjang as $idMenu => $isi) {
            $menu = $daftarMenu->get($idMenu);
            if (! $menu) {
                continue;     // menu sudah dihapus owner, dilewati
            }

            $tersedia = $menu->status === 'tersedia';
            $subtotal = $tersedia ? $menu->harga_jual * $isi['jumlah'] : 0;

            $item[] = [
                'menu'     => $menu,
                'jumlah'   => $isi['jumlah'],
                'catatan'  => $isi['catatan'],
                'tersedia' => $tersedia,
                'subtotal' => $subtotal,
            ];

            if ($tersedia) {
                $totalPorsi += $isi['jumlah'];
                $totalHarga += $subtotal;
            }
        }

        return ['item' => $item, 'totalPorsi' => $totalPorsi, 'totalHarga' => $totalHarga];
    }

    // Pelanggan harus membuka halaman lewat QR meja dulu
    private function wajibScanMeja(): void
    {
        if (! session('meja')) {
            abort(403, 'Silakan scan QR di meja terlebih dahulu.');
        }
    }
}