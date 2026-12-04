<?php

namespace App\Http\Controllers;

use App\Models\RiwayatStok;
use App\Models\Stok;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StokKeluarController extends Controller
{
    // ===== Halaman catat stok keluar (karyawan) =====
    public function index()
    {
        // Semua bahan beserta sisa stoknya, untuk pilihan di formulir dan tabel sisa stok
        $daftarStok = Stok::orderBy('nama_bahan')->get();

        // 10 catatan stok keluar terbaru, supaya karyawan bisa mengecek yang barusan dicatat
        $riwayatKeluar = RiwayatStok::with(['stok', 'user'])
            ->where('jenis', 'keluar')
            ->orderByDesc('tanggal')
            ->orderByDesc('id_riwayat')
            ->limit(10)
            ->get();

        return view('karyawan.stok-keluar', [
            'daftarStok'    => $daftarStok,
            'riwayatKeluar' => $riwayatKeluar,
        ]);
    }

    // ===== Simpan stok keluar: jumlah stok berkurang dan tercatat di riwayat =====
    public function store(Request $request)
    {
        $data = $request->validate([
            'id_stok'    => ['required', Rule::exists('stok', 'id_stok')],
            'jumlah'     => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'tanggal'    => ['required', 'date', 'before_or_equal:today'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'id_stok.required'        => 'Pilih bahan yang keluar.',
            'id_stok.exists'          => 'Bahan yang dipilih tidak ditemukan.',
            'jumlah.required'         => 'Jumlah stok keluar wajib diisi.',
            'jumlah.numeric'          => 'Jumlah harus berupa angka.',
            'jumlah.gt'               => 'Jumlah stok keluar harus lebih dari 0.',
            'jumlah.max'              => 'Jumlah terlalu besar.',
            'tanggal.required'        => 'Tanggal wajib diisi.',
            'tanggal.date'            => 'Format tanggal tidak benar.',
            'tanggal.before_or_equal' => 'Tanggal tidak boleh melewati hari ini.',
            'keterangan.max'          => 'Keterangan maksimal 255 karakter.',
        ]);

        // Tanggal dari formulir digabung dengan jam saat ini
        $tanggal = Carbon::parse($data['tanggal'])->setTimeFrom(now());

        // Kurangi stok dan catat riwayatnya dalam SATU transaksi
        $stok = DB::transaction(function () use ($data, $tanggal, $request) {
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
                'tanggal'    => $tanggal,
                'keterangan' => $data['keterangan'] ?? null,
            ]);

            return $stok->refresh();
        });

        $pesan = "Stok keluar {$stok->nama_bahan} berhasil dicatat. Sisa " . Stok::angka($stok->jumlah) . " {$stok->satuan}.";
        if ($stok->menipis()) {
            $pesan .= ' Stok sudah menipis, kabari owner.';
        }

        return redirect()->route('karyawan.stok.keluar')->with('sukses', $pesan);
    }
}