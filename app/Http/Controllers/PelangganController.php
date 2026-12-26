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
    // Batas jumlah satu baris keranjang dalam sekali pesan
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
            // Kategori Add Ons tidak tampil sebagai menu, karena dipilih di pop up
            ->reject(fn ($menu) => $menu->adalahTambahan())
            ->groupBy(fn ($menu) => $menu->kategori->nama_kategori);

        return view('pelanggan.menu', [
            'meja'           => $meja,
            'daftarMenu'     => $daftarMenu,
            'daftarTambahan' => $this->tambahanTersedia(),
            'ringkasan'      => $this->ringkasan(),
            // Angka di tombol + : jumlah porsi per menu, digabung dari semua pilihannya
            'jumlahPerMenu'  => collect(session('keranjang', []))->groupBy('id_menu')->map->sum('jumlah'),
        ]);
    }

    // ===== Simpan isi pop up pilihan ke keranjang =====
    // Dipakai untuk menambah menu baru dan untuk tombol Edit di keranjang.
    // Saat Edit, formulir ikut mengirim "baris" (kode baris keranjang yang sedang diubah)
    public function tambah(Request $request, Menu $menu)
    {
        $this->wajibScanMeja();

        $request->validate([
            'jumlah'     => ['required', 'integer', 'min:1', 'max:' . self::MAKS_JUMLAH],
            'catatan'    => ['nullable', 'string', 'max:100'],
            'pilihan'    => ['nullable', 'array'],
            'tambahan'   => ['nullable', 'array'],
            'tambahan.*' => ['integer'],
            'baris'      => ['nullable', 'string'],
        ], [
            'catatan.max' => 'Catatan maksimal 100 karakter.',
        ]);

        // Menu yang habis atau kategorinya disembunyikan tidak bisa ditambahkan
        if (! $this->bisaDipesan($menu)) {
            return back()->with('gagal', "{$menu->nama_menu} sedang tidak tersedia.");
        }

        $isi = [
            'id_menu'  => $menu->id_menu,
            'pilihan'  => $this->bacaPilihan($menu, $request->input('pilihan', [])),
            'tambahan' => $this->bacaTambahan($menu, $request->input('tambahan', [])),
            'catatan'  => trim((string) $request->input('catatan')),
        ];
        // Menu, pilihan, tambahan, dan catatan yang sama persis = satu baris keranjang.
        // Kalau ada yang beda (misalnya Ice dan Hot), menjadi baris sendiri
        $kode = 'b' . substr(md5(json_encode($isi)), 0, 12);
        $jumlah = (int) $request->input('jumlah');

        $keranjang = $this->bersihkanKeranjang(session('keranjang', []));
        $barisLama = (string) $request->input('baris');
        $sedangEdit = $barisLama !== '' && isset($keranjang[$barisLama]);

        // Jumlah yang sudah ada di baris lain dengan pilihan yang sama persis
        $sudahAda = $kode !== $barisLama ? ($keranjang[$kode]['jumlah'] ?? 0) : 0;

        if ($sudahAda + $jumlah > self::MAKS_JUMLAH) {
            return back()->with('gagal', 'Maksimal ' . self::MAKS_JUMLAH . ' porsi untuk pilihan yang sama.');
        }

        $isi['jumlah'] = $sudahAda + $jumlah;

        if ($sedangEdit) {
            // Baris lama diganti di tempat yang sama, supaya urutan keranjang tidak berubah
            $baru = [];
            foreach ($keranjang as $kodeBaris => $isiBaris) {
                if ($kodeBaris === $barisLama) {
                    $baru[$kode] = $isi;
                } elseif ($kodeBaris !== $kode) {
                    $baru[$kodeBaris] = $isiBaris;
                }
            }
            session(['keranjang' => $baru]);

            return redirect()->route('pelanggan.keranjang')->with('sukses', "{$menu->nama_menu} diperbarui.");
        }

        $keranjang[$kode] = $isi;
        session(['keranjang' => $keranjang]);

        // Kembali ke posisi menu tadi, bukan ke paling atas halaman
        return redirect()->to(route('pelanggan.menu', session('meja.kode')) . '#menu-' . $menu->id_menu)
            ->with('sukses', "{$menu->nama_menu} masuk keranjang.");
    }

    // ===== Halaman keranjang =====
    public function keranjang()
    {
        $this->wajibScanMeja();

        return view('pelanggan.keranjang', [
            'ringkasan'      => $this->ringkasan(),
            'daftarTambahan' => $this->tambahanTersedia(),
            // Nama yang pernah diisi di HP ini, supaya tidak perlu mengetik ulang
            'namaPemesan'    => session('nama_pemesan', ''),
        ]);
    }

    // ===== Simpan perubahan jumlah di keranjang =====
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

        // Jumlah dan nama yang baru diketik ikut disimpan dulu, supaya tidak hilang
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
            // Pastikan mejanya masih ada (bisa saja owner menghapus meja saat pelanggan sedang memilih menu).
            // Baris meja dikunci, supaya meja tidak bisa dihapus tepat saat pesanan sedang disimpan
            $meja = Meja::where('kode_qr', session('meja.kode'))->lockForUpdate()->first();

            if (! $meja) {
                throw ValidationException::withMessages([
                    'keranjang' => 'Meja ini sudah tidak dipakai. Silakan scan QR di meja lain, isi keranjangmu tetap tersimpan.',
                ]);
            }

            // Ambil ulang menu dan tambahannya dari database. Harga TIDAK diambil dari browser atau session.
            // lockForUpdate = baris menu dikunci sebentar, supaya status/harganya tidak berubah di tengah proses
            $daftarMenu = Menu::with('kategori')
                ->whereIn('id_menu', $this->semuaIdMenu($keranjang))
                ->lockForUpdate()
                ->get()
                ->keyBy('id_menu');

            $total = 0;
            $barisDetail = [];

            foreach ($keranjang as $isi) {
                $menu = $daftarMenu->get($isi['id_menu']);

                // Menu sudah dihapus, sedang habis, atau kategorinya disembunyikan: pesanan ditolak
                if (! $menu || ! $this->bisaDipesan($menu)) {
                    $namaMenu = $menu->nama_menu ?? 'Salah satu menu';
                    throw ValidationException::withMessages([
                        'keranjang' => "{$namaMenu} sedang tidak tersedia. Hapus dulu dari keranjang, lalu pesan lagi.",
                    ]);
                }

                // Tambahan (Extra Shot) dicek dengan cara yang sama
                $tambahan = collect($isi['tambahan'])->map(fn ($id) => $daftarMenu->get($id));
                if ($tambahan->contains(fn ($baris) => ! $this->tambahanBisaDipilih($baris))) {
                    throw ValidationException::withMessages([
                        'keranjang' => "Tambahan untuk {$menu->nama_menu} sedang tidak tersedia. Tekan Edit di keranjang, lalu pesan lagi.",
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
                    // Contoh: "Ice, Less Sweet, Normal Ice, + Extra Shot, jangan pakai sedotan"
                    'catatan'     => $this->teksRincian($isi, $tambahan) ?: null,
                ];

                // Tambahan disimpan sebagai baris sendiri, supaya harga dan labanya masuk laporan keuangan
                foreach ($tambahan as $baris) {
                    $total += $baris->harga_jual * $jumlah;

                    $barisDetail[] = [
                        'id_menu'     => $baris->id_menu,
                        'nama_menu'   => $baris->nama_menu,
                        'jumlah'      => $jumlah,
                        'harga_dasar' => $baris->harga_dasar,
                        'harga_jual'  => $baris->harga_jual,
                        'catatan'     => "untuk {$menu->nama_menu}",
                    ];
                }
            }

            $pesanan = Pesanan::create([
                'id_meja'        => $meja->id_meja,
                'nomor_meja'     => $meja->nomor_meja,   // disalin, supaya tetap ada walaupun meja dihapus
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

    // Menu boleh dipesan kalau statusnya "tersedia" DAN kategorinya "ditampilkan".
    // Isi kategori Add Ons tidak bisa dipesan sendiri, hanya lewat pop up menu lain
    private function bisaDipesan(Menu $menu): bool
    {
        return $menu->status === 'tersedia'
            && $menu->kategori
            && $menu->kategori->status === 'ditampilkan'
            && ! $menu->adalahTambahan();
    }

    // Tambahan boleh dipilih kalau masih ada, tersedia, dan kategori Add Ons ditampilkan
    private function tambahanBisaDipilih(?Menu $menu): bool
    {
        return $menu
            && $menu->status === 'tersedia'
            && $menu->adalahTambahan()
            && $menu->kategori->status === 'ditampilkan';
    }

    // Daftar tambahan yang ditawarkan di pop up (isi kategori Add Ons yang tersedia)
    private function tambahanTersedia()
    {
        return Menu::with('kategori')
            ->whereHas('kategori', fn ($kategori) => $kategori->where('nama_kategori', Menu::KATEGORI_TAMBAHAN))
            ->orderBy('id_menu')
            ->get()
            ->filter(fn ($menu) => $this->tambahanBisaDipilih($menu))
            ->values();
    }

    // Ambil pilihan suhu, kemanisan, dan es yang memang berlaku untuk menu ini.
    // Pilihan yang tidak dikenal diganti dengan pilihan awalnya (jadi isian dari browser tidak dipercaya begitu saja)
    private function bacaPilihan(Menu $menu, array $isian): array
    {
        $hasil = [];

        foreach ($menu->kelompokPilihan() as $kelompok) {
            // Minuman panas tidak punya pilihan es batu
            if ($kelompok === 'es' && ($hasil['suhu'] ?? null) === 'Hot') {
                continue;
            }

            $aturan = Menu::PILIHAN[$kelompok];
            $dipilih = $isian[$kelompok] ?? null;
            $hasil[$kelompok] = in_array($dipilih, $aturan['isi'], true) ? $dipilih : $aturan['awal'];
        }

        return $hasil;
    }

    // Ambil nomor id tambahan yang boleh dipakai menu ini
    private function bacaTambahan(Menu $menu, array $isian): array
    {
        if (! $menu->bolehTambahan()) {
            return [];
        }

        return $this->tambahanTersedia()
            ->pluck('id_menu')
            ->intersect(array_map('intval', $isian))
            ->values()
            ->all();
    }

    // Gabungkan pilihan, tambahan, dan catatan menjadi satu kalimat
    // (disimpan di kolom catatan, jadi otomatis muncul di struk dan halaman kasir)
    private function teksRincian(array $isi, $tambahan): string
    {
        return collect($isi['pilihan'])->values()
            ->merge(collect($tambahan)->filter()->map(fn ($baris) => '+ ' . $baris->nama_menu))
            ->push($isi['catatan'])
            ->filter(fn ($teks) => $teks !== '')
            ->implode(', ');
    }

    // Pelanggan hanya boleh membuka pesanannya sendiri
    // (supaya orang lain tidak bisa mengintip dengan mengganti angka di alamat)
    private function wajibPemilikPesanan(Pesanan $pesanan): void
    {
        if (! in_array($pesanan->id_pesanan, session('pesanan_saya', []))) {
            abort(403, 'Pesanan ini bukan milikmu.');
        }
    }

    // Cek lalu simpan jumlah dan nama pemesan dari formulir keranjang ke session
    // (dipakai oleh perbarui dan pesan)
    private function simpanIsianKeranjang(Request $request): void
    {
        $request->validate([
            'jumlah'         => ['required', 'array'],
            'jumlah.*'       => ['required', 'integer', 'min:0', 'max:' . self::MAKS_JUMLAH],
            'nama_pelanggan' => ['nullable', 'string', 'max:50'],
        ], [
            'jumlah.required'    => 'Keranjang masih kosong.',
            'jumlah.*.integer'   => 'Jumlah harus berupa angka bulat.',
            'jumlah.*.min'       => 'Jumlah tidak boleh kurang dari 0.',
            'jumlah.*.max'       => 'Maksimal ' . self::MAKS_JUMLAH . ' porsi untuk pilihan yang sama.',
            'nama_pelanggan.max' => 'Nama pemesan maksimal 50 karakter.',
        ]);

        // Nama pemesan disimpan di session, supaya tidak hilang saat keranjang diperbarui
        if ($request->has('nama_pelanggan')) {
            session(['nama_pemesan' => trim((string) $request->input('nama_pelanggan'))]);
        }

        // Menu yang sudah dihapus owner dikeluarkan dari keranjang
        $keranjang = $this->bersihkanKeranjang(session('keranjang', []));

        // Hanya baris yang memang ada di keranjang yang diproses
        foreach ($keranjang as $kode => $isi) {
            $jumlahBaru = (int) $request->input("jumlah.$kode", $isi['jumlah']);

            if ($jumlahBaru <= 0) {
                unset($keranjang[$kode]);      // jumlah 0 = dihapus dari keranjang
                continue;
            }

            $keranjang[$kode]['jumlah'] = $jumlahBaru;
        }

        session(['keranjang' => $keranjang]);
    }

    // Isi keranjang lengkap dengan nama dan harga terbaru dari database
    private function ringkasan(): array
    {
        // Menu yang sudah dihapus owner dikeluarkan dari keranjang
        $keranjang = $this->bersihkanKeranjang(session('keranjang', []));
        session(['keranjang' => $keranjang]);

        $daftarMenu = Menu::with('kategori')
            ->whereIn('id_menu', $this->semuaIdMenu($keranjang))
            ->get()
            ->keyBy('id_menu');

        $item = [];
        $totalPorsi = 0;
        $totalHarga = 0;

        foreach ($keranjang as $kode => $isi) {
            $menu = $daftarMenu->get($isi['id_menu']);
            if (! $menu) {
                continue;
            }

            $tambahan = collect($isi['tambahan'])->map(fn ($id) => $daftarMenu->get($id));

            // Menu habis, kategorinya disembunyikan, ATAU tambahannya habis = tidak dihitung ke total
            $menuTersedia = $this->bisaDipesan($menu);
            $tersedia = $menuTersedia
                && $tambahan->every(fn ($baris) => $this->tambahanBisaDipilih($baris));

            // Harga satu porsi = harga menu + harga tambahannya
            $hargaPorsi = $menu->harga_jual + $tambahan->filter()->sum('harga_jual');
            $subtotal = $tersedia ? $hargaPorsi * $isi['jumlah'] : 0;

            $item[] = [
                'kode'         => $kode,
                'menu'         => $menu,
                'jumlah'       => $isi['jumlah'],
                'pilihan'      => $isi['pilihan'],
                'tambahan'     => $isi['tambahan'],
                'catatan'      => $isi['catatan'],
                // Pilihan dan tambahan saja, tanpa catatan. Contoh: "Ice, Less Sweet, + Extra Shot"
                'rincian'      => $this->teksRincian(['catatan' => ''] + $isi, $tambahan),
                'hargaPorsi'   => $hargaPorsi,
                'menuTersedia' => $menuTersedia,
                'tersedia'     => $tersedia,
                'subtotal'     => $subtotal,
            ];

            if ($tersedia) {
                $totalPorsi += $isi['jumlah'];
                $totalHarga += $subtotal;
            }
        }

        return ['item' => $item, 'totalPorsi' => $totalPorsi, 'totalHarga' => $totalHarga];
    }

    // Semua nomor id menu di keranjang, termasuk tambahannya
    private function semuaIdMenu(array $keranjang): array
    {
        return collect($keranjang)
            ->flatMap(fn ($isi) => [$isi['id_menu'], ...$isi['tambahan']])
            ->unique()
            ->values()
            ->all();
    }

    // Keluarkan dari keranjang:
    // 1. menu yang sudah dihapus owner
    // 2. baris dengan bentuk lama (dari sebelum ada pop up pilihan), supaya halaman tidak error
    private function bersihkanKeranjang(array $keranjang): array
    {
        $keranjang = array_filter($keranjang, fn ($isi) => isset($isi['id_menu'], $isi['pilihan'], $isi['tambahan']));

        if ($keranjang === []) {
            return $keranjang;
        }

        $masihAda = Menu::whereIn('id_menu', array_column($keranjang, 'id_menu'))->pluck('id_menu')->all();

        return array_filter($keranjang, fn ($isi) => in_array($isi['id_menu'], $masihAda));
    }

    // Pelanggan harus membuka halaman lewat QR meja dulu
    private function wajibScanMeja(): void
    {
        if (! session('meja')) {
            abort(403, 'Silakan scan QR di meja terlebih dahulu.');
        }
    }
}