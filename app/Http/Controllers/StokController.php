<?php

namespace App\Http\Controllers;

use App\Models\RiwayatStok;
use App\Models\Stok;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StokController extends Controller
{
    private const PER_HALAMAN = 10;

    // ===== READ: daftar bahan dan riwayat stok per tanggal =====
    public function index(Request $request)
    {
        // Tabel 1: daftar bahan baku, urut abjad (pindah halaman lewat ?page=)
        $daftarStok = Stok::orderBy('nama_bahan')
            ->paginate(self::PER_HALAMAN)
            ->withQueryString();

        // ----- Filter riwayat -----
        // Tanggal yang dipilih owner (default hari ini, tidak boleh melewati hari ini)
        $tanggal = trim((string) $request->query('tanggal', ''));
        if (! $this->tanggalBenar($tanggal) || $tanggal > now()->toDateString()) {
            $tanggal = now()->toDateString();
        }

        // Kata kunci nama bahan, misalnya "matcha" (maksimal 100 huruf)
        $cari = mb_substr(trim((string) $request->query('cari', '')), 0, 100);

        // Tabel 2: riwayat stok pada tanggal itu (pindah halaman lewat ?halaman_riwayat=)
        $daftarRiwayat = RiwayatStok::with(['stok', 'user'])
            // join ke tabel stok supaya bisa dicari dan diurutkan berdasarkan nama bahan
            ->select('riwayat_stok.*')
            ->join('stok', 'stok.id_stok', '=', 'riwayat_stok.id_stok')
            ->whereDate('riwayat_stok.tanggal', $tanggal)
            ->when($cari !== '', function ($query) use ($cari) {
                $query->where('stok.nama_bahan', 'like', '%' . $cari . '%');
            })
            // Urut abjad nama bahan, lalu yang paling baru di atas
            ->orderBy('stok.nama_bahan')
            ->orderByDesc('riwayat_stok.tanggal')
            ->orderByDesc('riwayat_stok.id_riwayat')
            ->paginate(self::PER_HALAMAN, ['*'], 'halaman_riwayat')
            ->withQueryString();

        // Tulisan tanggal di atas tabel, contoh: "hari ini" atau "tanggal Senin, 7 Desember 2026"
        $teksTanggal = $tanggal === now()->toDateString()
            ? 'hari ini'
            : 'tanggal ' . Carbon::parse($tanggal)->locale('id')->translatedFormat('l, j F Y');

        return view('owner.stok', [
            'daftarStok'    => $daftarStok,
            'daftarRiwayat' => $daftarRiwayat,
            'tanggal'       => $tanggal,
            'cari'          => $cari,
            'teksTanggal'   => $teksTanggal,
        ]);
    }

    // ===== READ: rekap bulanan stok (stok awal, masuk, keluar, stok akhir per bahan) =====
    public function rekap(Request $request)
    {
        // Bulan yang dipilih owner, format tahun-bulan (contoh 2026-12), default bulan ini
        $bulanIni = now()->format('Y-m');
        $bulan    = trim((string) $request->query('bulan', ''));
        $cek      = \DateTime::createFromFormat('Y-m-d', $bulan . '-01');
        if ($cek === false || $cek->format('Y-m') !== $bulan || $bulan > $bulanIni) {
            $bulan = $bulanIni;
        }

        $awal  = Carbon::createFromFormat('Y-m-d', $bulan . '-01')->startOfDay();
        $akhir = $awal->copy()->endOfMonth();

        // Jumlahkan catatan stok per bahan:
        // - masuk/keluar selama bulan yang dipilih
        // - masuk/keluar SETELAH bulan itu (untuk menghitung mundur dari stok sekarang)
        $angka = DB::table('riwayat_stok')
            ->where('tanggal', '>=', $awal)
            ->groupBy('id_stok')
            ->selectRaw("id_stok,
                SUM(CASE WHEN tanggal <= ? AND jenis = 'masuk'  THEN jumlah ELSE 0 END) AS total_masuk,
                SUM(CASE WHEN tanggal <= ? AND jenis = 'keluar' THEN jumlah ELSE 0 END) AS total_keluar,
                SUM(CASE WHEN tanggal >  ? AND jenis = 'masuk'  THEN jumlah ELSE 0 END) AS masuk_setelah,
                SUM(CASE WHEN tanggal >  ? AND jenis = 'keluar' THEN jumlah ELSE 0 END) AS keluar_setelah",
                [$akhir, $akhir, $akhir, $akhir])
            ->get()
            ->keyBy('id_stok');

        // Semua catatan stok selama bulan itu, untuk rincian tanggal
        $semuaRiwayat = RiwayatStok::with('user')
            ->whereBetween('tanggal', [$awal, $akhir])
            ->orderBy('tanggal')
            ->orderBy('id_riwayat')
            ->get();
        $riwayatPerBahan = $semuaRiwayat->groupBy('id_stok');

        // Gabungkan per bahan, urut abjad; bahan tanpa stok dan tanpa catatan bulan itu tidak ditampilkan
        $ringkasan = Stok::orderBy('nama_bahan')->get()
            ->map(function ($stok) use ($angka, $riwayatPerBahan) {
                $data          = $angka->get($stok->id_stok);
                $masuk         = (float) ($data->total_masuk ?? 0);
                $keluar        = (float) ($data->total_keluar ?? 0);
                $masukSetelah  = (float) ($data->masuk_setelah ?? 0);
                $keluarSetelah = (float) ($data->keluar_setelah ?? 0);

                // Hitung mundur dari stok sekarang (kolom stok.jumlah):
                // stok akhir bulan = stok sekarang - masuk setelah bulan itu + keluar setelah bulan itu
                // stok awal bulan  = sisa stok terakhir bulan sebelumnya
                //                  = stok akhir bulan - masuk bulan itu + keluar bulan itu
                $stokAkhir = (float) $stok->jumlah - $masukSetelah + $keluarSetelah;
                $stokAwal  = $stokAkhir - $masuk + $keluar;

                return (object) [
                    'stok'       => $stok,
                    'stok_awal'  => $stokAwal,
                    'masuk'      => $masuk,
                    'keluar'     => $keluar,
                    'stok_akhir' => $stokAkhir,
                    'riwayat'    => $riwayatPerBahan->get($stok->id_stok, collect()),
                ];
            })
            // Bahan yang baru dibuat setelah bulan itu tidak ikut ditampilkan
            ->filter(fn ($b) => $b->stok->created_at === null || $b->stok->created_at <= $akhir)
            ->filter(fn ($b) => $b->stok_awal != 0 || $b->masuk > 0 || $b->keluar > 0)
            ->values();

        return view('owner.stok-rekap', [
            'bulan'      => $bulan,
            'teksBulan'  => $awal->locale('id')->translatedFormat('F Y'),
            'ringkasan'  => $ringkasan,
            'rekapAkhir' => [
                'bahan'  => $ringkasan->count(),
                'masuk'  => $semuaRiwayat->where('jenis', 'masuk')->count(),
                'keluar' => $semuaRiwayat->where('jenis', 'keluar')->count(),
            ],
        ]);
    }

    // ===== CREATE: tambah bahan baru =====
    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_bahan'    => ['required', 'string', 'max:100', Rule::unique('stok', 'nama_bahan')],
            'satuan'        => ['required', 'string', 'max:20'],
            'jumlah_awal'   => ['nullable', 'integer', 'min:0', 'max:99999999'],
            'batas_minimum' => ['required', 'integer', 'min:0', 'max:99999999'],
        ], $this->pesanBahan());

        $jumlahAwal = (int) ($data['jumlah_awal'] ?? 0);

        // Simpan bahan dan riwayat stok awal sekaligus (kalau salah satu gagal, dua-duanya batal)
        DB::transaction(function () use ($data, $jumlahAwal, $request) {
            $stok = Stok::create([
                'nama_bahan'    => $data['nama_bahan'],
                'satuan'        => $data['satuan'],
                'jumlah'        => $jumlahAwal,
                'batas_minimum' => $data['batas_minimum'],
            ]);

            if ($jumlahAwal > 0) {
                RiwayatStok::create([
                    'id_stok'    => $stok->id_stok,
                    'id_user'    => $request->user()->id_user,
                    'jenis'      => 'masuk',
                    'jumlah'     => $jumlahAwal,
                    'tanggal'    => now(),
                    'keterangan' => 'Stok awal',
                ]);
            }
        });

        return redirect()->route('owner.stok.index')->with('sukses', 'Bahan berhasil ditambahkan.');
    }

    // ===== UPDATE: ubah nama, satuan, atau batas minimum (jumlah tidak diubah di sini) =====
    public function update(Request $request, Stok $stok)
    {
        $data = $request->validate([
            'nama_bahan'    => ['required', 'string', 'max:100', Rule::unique('stok', 'nama_bahan')->ignore($stok->id_stok, 'id_stok')],
            'satuan'        => ['required', 'string', 'max:20'],
            'batas_minimum' => ['required', 'integer', 'min:0', 'max:99999999'],
        ], $this->pesanBahan());

        $stok->update($data);

        return back()->with('sukses', 'Data bahan berhasil disimpan.');
    }

    // ===== Catat stok masuk (misalnya habis belanja bahan) =====
    public function masuk(Request $request, Stok $stok)
    {
        $data = $request->validateWithBag('masuk', [
            'jumlah'     => ['required', 'integer', 'min:1', 'max:99999999'],
            'tanggal'    => ['required', 'date', 'before_or_equal:today'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'jumlah.required'         => 'Jumlah stok masuk wajib diisi.',
            'jumlah.integer'          => 'Jumlah harus berupa angka bulat (tanpa koma).',
            'jumlah.min'              => 'Jumlah stok masuk minimal 1.',
            'jumlah.max'              => 'Jumlah terlalu besar.',
            'tanggal.required'        => 'Tanggal wajib diisi.',
            'tanggal.date'            => 'Format tanggal tidak benar.',
            'tanggal.before_or_equal' => 'Tanggal tidak boleh melewati hari ini.',
            'keterangan.max'          => 'Keterangan maksimal 255 karakter.',
        ]);

        // Tanggal dari formulir digabung dengan jam saat ini
        $tanggal = Carbon::parse($data['tanggal'])->setTimeFrom(now());

        // Tambah jumlah stok dan catat riwayatnya sekaligus
        DB::transaction(function () use ($stok, $data, $tanggal, $request) {
            $stokTerkunci = Stok::whereKey($stok->id_stok)->lockForUpdate()->first();
            $stokTerkunci->increment('jumlah', $data['jumlah']);

            RiwayatStok::create([
                'id_stok'    => $stok->id_stok,
                'id_user'    => $request->user()->id_user,
                'jenis'      => 'masuk',
                'jumlah'     => $data['jumlah'],
                'tanggal'    => $tanggal,
                'keterangan' => $data['keterangan'] ?? null,
            ]);
        });

        return back()->with('sukses', "Stok masuk {$stok->nama_bahan} berhasil dicatat.");
    }

    // ===== DELETE: hapus bahan (hanya kalau belum punya riwayat) =====
    public function destroy(Stok $stok)
    {
        if ($stok->riwayat()->exists()) {
            return back()->with('gagal', "Bahan {$stok->nama_bahan} sudah punya riwayat stok, jadi tidak bisa dihapus.");
        }

        $stok->delete();

        return back()->with('sukses', 'Bahan berhasil dihapus.');
    }

    // Cek tanggal dari filter benar-benar berformat tahun-bulan-tanggal (contoh 2026-12-08)
    private function tanggalBenar(string $tanggal): bool
    {
        $hasil = \DateTime::createFromFormat('Y-m-d', $tanggal);

        return $hasil !== false && $hasil->format('Y-m-d') === $tanggal;
    }

    // Pesan error formulir bahan
    private function pesanBahan(): array
    {
        return [
            'nama_bahan.required'    => 'Nama bahan wajib diisi.',
            'nama_bahan.max'         => 'Nama bahan maksimal 100 karakter.',
            'nama_bahan.unique'      => 'Nama bahan itu sudah ada.',
            'satuan.required'        => 'Satuan wajib diisi, misalnya kg, liter, atau pcs.',
            'satuan.max'             => 'Satuan maksimal 20 karakter.',
            'jumlah_awal.integer'    => 'Jumlah awal harus berupa angka bulat (tanpa koma).',
            'jumlah_awal.min'        => 'Jumlah awal tidak boleh kurang dari 0.',
            'jumlah_awal.max'        => 'Jumlah awal terlalu besar.',
            'batas_minimum.required' => 'Batas minimum wajib diisi.',
            'batas_minimum.integer'  => 'Batas minimum harus berupa angka bulat (tanpa koma).',
            'batas_minimum.min'      => 'Batas minimum tidak boleh kurang dari 0.',
            'batas_minimum.max'      => 'Batas minimum terlalu besar.',
        ];
    }
}