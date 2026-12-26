<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TransaksiController extends Controller
{
    private const PER_HALAMAN = 10;

    // ===== Daftar transaksi HARI INI (pesanan yang sudah dibayar) =====
    // Transaksi tanggal sebelumnya dilihat di Laporan Keuangan
    public function index(Request $request)
    {
        $request->validate([
            'metode' => ['nullable', Rule::in(['semua', 'tunai', 'QRIS'])],
        ]);

        $metode = $request->query('metode', 'semua');

        // getTransaksiHariIni: data pembayaran hari ini beserta pesanan, meja, kasir,
        // dan rincian menu yang dipesan (detail_pesanan, nama menunya tersalin di sana)
        $query = Pembayaran::with(['pesanan.meja', 'pesanan.detail', 'kasir'])
            ->whereDate('waktu_bayar', today())
            ->when($metode !== 'semua', fn ($q) => $q->where('metode', $metode));

        // Ringkasan di bawah tabel dihitung dari SEMUA transaksi hari ini, bukan hanya halaman ini
        $jumlahTransaksi = (clone $query)->count();
        $totalNilai = (clone $query)
            ->join('pesanan', 'pesanan.id_pesanan', '=', 'pembayaran.id_pesanan')
            ->sum('pesanan.total');

        // Transaksi terbaru di paling atas
        $daftarTransaksi = $query
            ->orderByDesc('waktu_bayar')
            ->paginate(self::PER_HALAMAN)
            ->withQueryString();

        return view('owner.transaksi', [
            'daftarTransaksi' => $daftarTransaksi,
            'metode'          => $metode,
            'jumlahTransaksi' => $jumlahTransaksi,
            'totalNilai'      => $totalNilai,
        ]);
    }
}