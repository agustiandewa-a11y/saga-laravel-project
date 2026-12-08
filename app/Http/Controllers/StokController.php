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

    // ===== READ: daftar bahan dan riwayat stok per minggu =====
    public function index(Request $request)
    {
        // Tabel 1: daftar bahan baku, urut abjad (pindah halaman lewat ?page=)
        $daftarStok = Stok::orderBy('nama_bahan')
            ->paginate(self::PER_HALAMAN)
            ->withQueryString();

        // ----- Minggu yang ditampilkan -----
        // 0 = minggu ini (default), -1 = minggu lalu, -2 = dua minggu lalu, dan seterusnya.
        // Tidak bisa lebih dari 0 karena minggu depan belum ada riwayatnya.
        $minggu = (int) $request->query('minggu', 0);
        $minggu = max(-520, min(0, $minggu));

        // Senin sampai Minggu dari minggu yang dipilih
        $mulai  = now()->startOfWeek(Carbon::MONDAY)->addWeeks($minggu);
        $sampai = $mulai->copy()->endOfWeek(Carbon::SUNDAY);

        // Kata kunci nama bahan, misalnya "matcha" (maksimal 100 huruf)
        $cari = mb_substr(trim((string) $request->query('cari', '')), 0, 100);

        // Tabel 2: riwayat stok minggu itu (pindah halaman lewat ?halaman_riwayat=)
        $daftarRiwayat = RiwayatStok::with(['stok', 'user'])
            // join ke tabel stok supaya bisa dicari dan diurutkan berdasarkan nama bahan
            ->select('riwayat_stok.*')
            ->join('stok', 'stok.id_stok', '=', 'riwayat_stok.id_stok')
            ->whereBetween('riwayat_stok.tanggal', [$mulai, $sampai])
            ->when($cari !== '', function ($query) use ($cari) {
                $query->where('stok.nama_bahan', 'like', '%' . $cari . '%');
            })
            // Urut abjad nama bahan, lalu yang paling baru di atas
            ->orderBy('stok.nama_bahan')
            ->orderByDesc('riwayat_stok.tanggal')
            ->orderByDesc('riwayat_stok.id_riwayat')
            ->paginate(self::PER_HALAMAN, ['*'], 'halaman_riwayat')
            ->withQueryString();

        // Tulisan minggu, contoh: "minggu ini (7 Des sampai 13 Des 2026)"
        $rentang = $mulai->locale('id')->translatedFormat('j M') . ' sampai '
            . $sampai->locale('id')->translatedFormat('j M Y');

        if ($minggu === 0) {
            $teksMinggu = 'minggu ini (' . $rentang . ')';
        } elseif ($minggu === -1) {
            $teksMinggu = 'minggu lalu (' . $rentang . ')';
        } else {
            $teksMinggu = 'minggu ' . $rentang;
        }

        return view('owner.stok', [
            'daftarStok'    => $daftarStok,
            'daftarRiwayat' => $daftarRiwayat,
            'minggu'        => $minggu,
            'cari'          => $cari,
            'rentang'       => $rentang,
            'teksMinggu'    => $teksMinggu,
        ]);
    }

    // ===== CREATE: tambah bahan baru =====
    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_bahan'    => ['required', 'string', 'max:100', Rule::unique('stok', 'nama_bahan')],
            'satuan'        => ['required', 'string', 'max:20'],
            'jumlah_awal'   => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'batas_minimum' => ['required', 'numeric', 'min:0', 'max:99999999'],
        ], $this->pesanBahan());

        $jumlahAwal = (float) ($data['jumlah_awal'] ?? 0);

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
            'batas_minimum' => ['required', 'numeric', 'min:0', 'max:99999999'],
        ], $this->pesanBahan());

        $stok->update($data);

        return back()->with('sukses', 'Data bahan berhasil disimpan.');
    }

    // ===== Catat stok masuk (misalnya habis belanja bahan) =====
    public function masuk(Request $request, Stok $stok)
    {
        $data = $request->validateWithBag('masuk', [
            'jumlah'     => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'tanggal'    => ['required', 'date', 'before_or_equal:today'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'jumlah.required'         => 'Jumlah stok masuk wajib diisi.',
            'jumlah.numeric'          => 'Jumlah harus berupa angka.',
            'jumlah.gt'               => 'Jumlah stok masuk harus lebih dari 0.',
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

    // Pesan error formulir bahan
    private function pesanBahan(): array
    {
        return [
            'nama_bahan.required'    => 'Nama bahan wajib diisi.',
            'nama_bahan.max'         => 'Nama bahan maksimal 100 karakter.',
            'nama_bahan.unique'      => 'Nama bahan itu sudah ada.',
            'satuan.required'        => 'Satuan wajib diisi, misalnya kg, liter, atau pcs.',
            'satuan.max'             => 'Satuan maksimal 20 karakter.',
            'jumlah_awal.numeric'    => 'Jumlah awal harus berupa angka.',
            'jumlah_awal.min'        => 'Jumlah awal tidak boleh kurang dari 0.',
            'jumlah_awal.max'        => 'Jumlah awal terlalu besar.',
            'batas_minimum.required' => 'Batas minimum wajib diisi.',
            'batas_minimum.numeric'  => 'Batas minimum harus berupa angka.',
            'batas_minimum.min'      => 'Batas minimum tidak boleh kurang dari 0.',
            'batas_minimum.max'      => 'Batas minimum terlalu besar.',
        ];
    }
}