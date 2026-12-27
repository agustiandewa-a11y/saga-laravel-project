<?php

namespace App\Http\Controllers;

use App\Models\RiwayatStok;
use App\Models\Stok;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StokKeluarController extends Controller
{
    // Pilihan keterangan stok keluar (sesuai aturan: dicatat saat kemasan sudah habis, rusak, atau terbuang)
    public const PILIHAN_KETERANGAN = [
        'Kemasan sudah habis dipakai',
        'Bahan rusak atau basi',
        'Terbuang atau tumpah',
        'Lainnya',
    ];

    // ===== Halaman catat stok keluar (karyawan) =====
    public function index()
    {
        // Semua bahan beserta sisa stoknya, untuk pilihan di formulir
        $daftarStok = Stok::orderBy('nama_bahan')->get();

        // Hanya bahan yang perlu dilaporkan ke owner: menipis atau habis.
        // Urutan: yang habis paling atas, lalu sisanya urut abjad.
        $stokPerluLapor = $daftarStok
            ->filter(fn ($stok) => $stok->menipis())
            ->sortBy(fn ($stok) => [(float) $stok->jumlah > 0 ? 1 : 0, $stok->nama_bahan])
            ->values();

        // 10 catatan stok keluar terbaru, supaya karyawan bisa mengecek yang barusan dicatat
        $riwayatKeluar = RiwayatStok::with(['stok', 'user'])
            ->where('jenis', 'keluar')
            ->orderByDesc('tanggal')
            ->orderByDesc('id_riwayat')
            ->limit(10)
            ->get();

        return view('karyawan.stok-keluar', [
            'daftarStok'        => $daftarStok,
            'stokPerluLapor'    => $stokPerluLapor,
            'riwayatKeluar'     => $riwayatKeluar,
            'pilihanKeterangan' => self::PILIHAN_KETERANGAN,
        ]);
    }

    // ===== Simpan stok keluar: jumlah stok berkurang dan tercatat di riwayat =====
    public function store(Request $request)
    {
        $data = $request->validate([
            'id_stok'            => ['required', Rule::exists('stok', 'id_stok')],
            // Stok dihitung per kemasan, jadi hanya angka bulat (1 kotak, 2 botol)
            'jumlah'             => ['required', 'integer', 'min:1', 'max:99999999'],
            'pilihan_keterangan' => ['required', Rule::in(self::PILIHAN_KETERANGAN)],
            // Kotak isi sendiri hanya wajib kalau memilih "Lainnya"
            'keterangan_lain'    => ['nullable', 'required_if:pilihan_keterangan,Lainnya', 'string', 'max:200'],
        ], [
            'id_stok.required'            => 'Pilih bahan yang keluar.',
            'id_stok.exists'              => 'Bahan yang dipilih tidak ditemukan.',
            'jumlah.required'             => 'Jumlah stok keluar wajib diisi.',
            'jumlah.integer'              => 'Jumlah harus berupa angka bulat (tanpa koma).',
            'jumlah.min'                  => 'Jumlah stok keluar minimal 1.',
            'jumlah.max'                  => 'Jumlah terlalu besar.',
            'pilihan_keterangan.required' => 'Pilih keterangan stok keluar.',
            'pilihan_keterangan.in'       => 'Keterangan yang dipilih tidak tersedia.',
            'keterangan_lain.required_if' => 'Tulis keterangannya karena memilih Lainnya.',
            'keterangan_lain.max'         => 'Keterangan maksimal 200 karakter.',
        ]);

        // Teks yang disimpan: pilihan yang dipilih, atau "Lainnya: ..." kalau isi sendiri
        $keterangan = $data['pilihan_keterangan'] === 'Lainnya'
            ? 'Lainnya: ' . trim($data['keterangan_lain'])
            : $data['pilihan_keterangan'];

        // Kurangi stok dan catat riwayatnya dalam SATU transaksi
        $stok = DB::transaction(function () use ($data, $keterangan, $request) {
            // Kunci baris bahan, supaya dua karyawan tidak mengurangi stok yang sama bersamaan
            $stok = Stok::whereKey($data['id_stok'])->lockForUpdate()->first();

            // Stok tidak boleh dikurangi melebihi jumlah yang ada
            if ((float) $data['jumlah'] > (float) $stok->jumlah) {
                throw ValidationException::withMessages([
                    'jumlah' => "Stok {$stok->nama_bahan} hanya tersisa " . Stok::angka($stok->jumlah) . " {$stok->satuan}.",
                ]);
            }

            $stok->decrement('jumlah', $data['jumlah']);

            RiwayatStok::create([
                'id_stok'    => $stok->id_stok,
                'id_user'    => $request->user()->id_user,   // karyawan yang mencatat
                'jenis'      => 'keluar',
                'jumlah'     => $data['jumlah'],
                'tanggal'    => now(),                       // otomatis: tanggal dan jam saat disimpan
                'keterangan' => $keterangan,
            ]);

            return $stok->refresh();
        });

        $pesan = "Stok keluar {$stok->nama_bahan} berhasil dicatat. Sisa " . Stok::angka($stok->jumlah) . " {$stok->satuan}.";

        // Pesan tambahan supaya karyawan tahu harus melapor ke owner
        if ((float) $stok->jumlah <= 0) {
            $pesan .= ' Stok sudah habis, kabari owner.';
        } elseif ($stok->menipis()) {
            $pesan .= ' Stok sudah menipis, kabari owner.';
        }

        return redirect()->route('karyawan.stok.keluar')->with('sukses', $pesan);
    }
}