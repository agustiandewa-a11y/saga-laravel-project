<?php

namespace App\Http\Controllers;

use App\Models\Meja;
use App\Models\Menu;
use App\Models\Pesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PelangganController extends Controller
{
    // Batas jumlah satu menu dalam sekali pesan
    private const MAKS_JUMLAH = 20;

    // ===== Halaman menu yang terbuka setelah pelanggan scan QR di meja =====
    public function menu(string $kode)
    {
        // Cari meja dari kode di QR (contoh: MEJA-01)
        $meja = Meja::where('kode_qr', $kode)->first();

        // Kode QR tidak ada di tabel meja: tampilkan pesan "QR Code tidak dikenali" (sesuai sequence Scan QR)
        if (! $meja) {
            return response()->view('pelanggan.qr-salah', [], 404);
        }

        // Simpan meja di session, supaya keranjang dan pesanan nanti tahu ini meja berapa
        session(['meja' => [
            'id'    => $meja->id_meja,
            'nomor' => $meja->nomor_meja,
            'kode'  => $meja->kode_qr,
        ]]);

        // Hanya menu dari kategori yang DITAMPILKAN, dikelompokkan per nama kategori.
        // Kategori yang disembunyikan owner beserta semua menunya tidak ikut diambil,
        // jadi tombol kategorinya di atas halaman juga ikut hilang.
        $daftarMenu = Menu::with('kategori')
            ->whereHas('kategori', fn ($kategori) => $kategori->ditampilkan())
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

        // Menu yang habis atau kategorinya disembunyikan tidak bisa ditambahkan
        if (! $this->bisaDipesan($menu)) {
            return back()->with('gagal', "{$menu->nama_menu} sedang tidak tersedia.");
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

        return view('pelanggan.keranjang', [
            'ringkasan'   => $this->ringkasan(),
            // Nama yang pernah diisi di HP ini, supaya tidak perlu mengetik ulang
            'namaPemesan' => session('nama_pemesan', ''),
        ]);
    }

    // ===== Simpan perubahan jumlah dan catatan di keranjang =====
    public function perbarui(Request $request)
    {
        $this->wajibScanMeja();

        $this->simpanIsianKeranjang($request);

        return redirect()->route('pelanggan.keranjang')->with('sukses', 'Keranjang diperbarui.');
    }

    // ===== Kirim pesanan (simpan ke tabel pesanan dan detail_pesanan) =====
    public function pesan(Request $request)
    {
        $this->wajibScanMeja();

        // Catatan dan nama yang baru diketik ikut disimpan dulu, supaya tidak hilang
        $this->simpanIsianKeranjang($request);

        $keranjang = session('keranjang', []);

        if (count($keranjang) === 0) {
            throw ValidationException::withMessages(['keranjang' => 'Keranjang masih kosong.']);
        }

        // Nama pemesan wajib diisi (dicetak di struk waiter)
        $nama = trim((string) session('nama_pemesan', ''));
        if ($nama === '') {
            throw ValidationException::withMessages([
                'nama_pelanggan' => 'Tulis nama pemesan dulu, supaya pesanan mudah diantar.',
            ]);
        }

        // Semua langkah simpan dibungkus transaksi:
        // kalau ada satu yang gagal, semuanya dibatalkan (tidak ada pesanan setengah jadi)
        $pesanan = DB::transaction(function () use ($keranjang, $nama) {
            // Ambil ulang menu dari database. Harga TIDAK diambil dari browser atau session.
            // lockForUpdate = baris menu dikunci sebentar, supaya status/harganya tidak berubah di tengah proses
            $daftarMenu = Menu::with('kategori')
                ->whereIn('id_menu', array_keys($keranjang))
                ->lockForUpdate()
                ->get()
                ->keyBy('id_menu');

            $total = 0;
            $barisDetail = [];

            foreach ($keranjang as $idMenu => $isi) {
                $menu = $daftarMenu->get($idMenu);

                // Menu sudah dihapus, sedang habis, atau kategorinya disembunyikan: pesanan ditolak
                if (! $menu || ! $this->bisaDipesan($menu)) {
                    $namaMenu = $menu->nama_menu ?? 'Salah satu menu';
                    throw ValidationException::withMessages([
                        'keranjang' => "{$namaMenu} sedang tidak tersedia. Hapus dulu dari keranjang, lalu pesan lagi.",
                    ]);
                }

                $jumlah = (int) $isi['jumlah'];
                $total += $menu->harga_jual * $jumlah;

                $barisDetail[] = [
                    'id_menu'     => $menu->id_menu,
                    'nama_menu'   => $menu->nama_menu,     // disalin dari menu saat ini
                    'jumlah'      => $jumlah,
                    'harga_dasar' => $menu->harga_dasar,   // disalin dari menu saat ini
                    'harga_jual'  => $menu->harga_jual,    // disalin dari menu saat ini
                    'catatan'     => $isi['catatan'] !== '' ? $isi['catatan'] : null,
                ];
            }

            $pesanan = Pesanan::create([
                'id_meja'        => session('meja.id'),
                'nama_pelanggan' => $nama,
                'total'          => $total,
                'status'         => 'menunggu pembayaran',
            ]);

            // Simpan semua baris detail sekaligus, otomatis terhubung ke pesanan ini
            $pesanan->detail()->createMany($barisDetail);

            return $pesanan;
        });

        // Berhasil: keranjang dikosongkan, nomor pesanan dicatat sebagai milik pelanggan ini
        // (nama pemesan tetap diingat untuk pesanan berikutnya)
        session()->forget('keranjang');
        session()->push('pesanan_saya', $pesanan->id_pesanan);

        return redirect()
            ->route('pelanggan.status', $pesanan)
            ->with('sukses', 'Pesanan terkirim. Silakan bayar di kasir.');
    }

    // ===== Halaman status pesanan =====
    public function status(Pesanan $pesanan)
    {
        $this->wajibPemilikPesanan($pesanan);

        $pesanan->load(['meja', 'detail', 'pembayaran']);

        // Nomor tahapan di bagian atas halaman (lihat layouts/pelanggan.blade.php)
        $langkah = match ($pesanan->status) {
            'menunggu pembayaran' => 3,   // Bayar di kasir
            'diproses'            => 4,   // Pesanan dibuat
            default               => 5,   // selesai: semua tahap tercentang
        };

        return view('pelanggan.status', [
            'pesanan' => $pesanan,
            'langkah' => $langkah,
        ]);
    }

    // ===== Halaman struk (sesuai sequence Terima Struk Digital) =====
    public function struk(Pesanan $pesanan)
    {
        $this->wajibPemilikPesanan($pesanan);

        $pesanan->load(['meja', 'detail', 'pembayaran.kasir']);

        // Struk baru ada setelah kasir mencatat pembayaran
        if (! $pesanan->pembayaran) {
            return redirect()
                ->route('pelanggan.status', $pesanan)
                ->with('gagal', 'Struk tersedia setelah pembayaran diterima kasir.');
        }

        return view('pelanggan.struk', ['pesanan' => $pesanan]);
    }

    // ===== Riwayat pesanan dari perangkat ini (sesuai sequence Lihat Riwayat Pesanan) =====
    public function riwayat()
    {
        // "Perangkat" = browser pelanggan. Nomor pesanannya tersimpan di session pesanan_saya
        $daftarPesanan = Pesanan::with('meja')
            ->whereIn('id_pesanan', session('pesanan_saya', []))
            ->orderByDesc('id_pesanan')
            ->get();

        return view('pelanggan.riwayat', ['daftarPesanan' => $daftarPesanan]);
    }

    // Menu boleh dipesan kalau statusnya "tersedia" DAN kategorinya "ditampilkan"
    private function bisaDipesan(Menu $menu): bool
    {
        return $menu->status === 'tersedia'
            && $menu->kategori
            && $menu->kategori->status === 'ditampilkan';
    }

    // Pelanggan hanya boleh membuka pesanannya sendiri
    // (supaya orang lain tidak bisa mengintip dengan mengganti angka di alamat)
    private function wajibPemilikPesanan(Pesanan $pesanan): void
    {
        if (! in_array($pesanan->id_pesanan, session('pesanan_saya', []))) {
            abort(403, 'Pesanan ini bukan milikmu.');
        }
    }

    // Cek lalu simpan jumlah, catatan, dan nama pemesan dari formulir keranjang ke session
    // (dipakai oleh perbarui dan pesan)
    private function simpanIsianKeranjang(Request $request): void
    {
        $request->validate([
            'jumlah'         => ['required', 'array'],
            'jumlah.*'       => ['required', 'integer', 'min:0', 'max:' . self::MAKS_JUMLAH],
            'catatan'        => ['nullable', 'array'],
            'catatan.*'      => ['nullable', 'string', 'max:100'],
            'nama_pelanggan' => ['nullable', 'string', 'max:50'],
        ], [
            'jumlah.required'    => 'Keranjang masih kosong.',
            'jumlah.*.integer'   => 'Jumlah harus berupa angka bulat.',
            'jumlah.*.min'       => 'Jumlah tidak boleh kurang dari 0.',
            'jumlah.*.max'       => 'Maksimal ' . self::MAKS_JUMLAH . ' porsi untuk satu menu.',
            'catatan.*.max'      => 'Catatan maksimal 100 karakter.',
            'nama_pelanggan.max' => 'Nama pemesan maksimal 50 karakter.',
        ]);

        // Nama pemesan disimpan di session, supaya tidak hilang saat keranjang diperbarui
        if ($request->has('nama_pelanggan')) {
            session(['nama_pemesan' => trim((string) $request->input('nama_pelanggan'))]);
        }

        // Menu yang sudah dihapus owner dikeluarkan dari keranjang
        $keranjang = $this->buangMenuTerhapus(session('keranjang', []));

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
    }

    // Isi keranjang lengkap dengan nama dan harga terbaru dari database
    private function ringkasan(): array
    {
        // Menu yang sudah dihapus owner dikeluarkan dari keranjang
        $keranjang = $this->buangMenuTerhapus(session('keranjang', []));
        session(['keranjang' => $keranjang]);

        $daftarMenu = Menu::with('kategori')
            ->whereIn('id_menu', array_keys($keranjang))
            ->get()
            ->keyBy('id_menu');

        $item = [];
        $totalPorsi = 0;
        $totalHarga = 0;

        foreach ($keranjang as $idMenu => $isi) {
            $menu = $daftarMenu->get($idMenu);
            if (! $menu) {
                continue;
            }

            // Menu habis ATAU kategorinya disembunyikan = tidak dihitung ke total
            $tersedia = $this->bisaDipesan($menu);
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

    // Keluarkan dari keranjang menu yang sudah dihapus owner
    // (misalnya menu sudah masuk keranjang pelanggan, lalu owner menghapusnya)
    private function buangMenuTerhapus(array $keranjang): array
    {
        if ($keranjang === []) {
            return $keranjang;
        }

        $masihAda = Menu::whereIn('id_menu', array_keys($keranjang))->pluck('id_menu')->all();

        return array_intersect_key($keranjang, array_flip($masihAda));
    }

    // Pelanggan harus membuka halaman lewat QR meja dulu
    private function wajibScanMeja(): void
    {
        if (! session('meja')) {
            abort(403, 'Silakan scan QR di meja terlebih dahulu.');
        }
    }
}