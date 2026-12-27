<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\Stok;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    // ===== Dashboard owner: ringkasan hari ini (sesuai sequence Dashboard) =====
    public function index()
    {
        // ambilRingkasan: pemasukan hari ini per metode bayar (dari Tabel Pembayaran + Tabel Pesanan)
        $pemasukan = DB::table('pembayaran as b')
            ->join('pesanan as p', 'p.id_pesanan', '=', 'b.id_pesanan')
            ->whereDate('b.waktu_bayar', today())
            ->groupBy('b.metode')
            ->selectRaw('b.metode, COUNT(*) as jumlah, SUM(p.total) as nilai')
            ->get()
            ->keyBy('metode');

        $ringkasan = [
            'tunai'         => (float) ($pemasukan['tunai']->nilai ?? 0),
            'jumlahTunai'   => (int) ($pemasukan['tunai']->jumlah ?? 0),
            'qris'          => (float) ($pemasukan['QRIS']->nilai ?? 0),
            'jumlahQris'    => (int) ($pemasukan['QRIS']->jumlah ?? 0),
            // Semua pesanan yang masuk hari ini, termasuk yang belum dibayar (yang dibatalkan tidak dihitung)
            'jumlahPesanan' => Pesanan::whereDate('waktu_pesan', today())->where('status', '!=', 'dibatalkan')->count(),
            'menungguBayar' => Pesanan::whereDate('waktu_pesan', today())->where('status', 'menunggu pembayaran')->count(),
        ];
        $ringkasan['totalPenjualan'] = $ringkasan['tunai'] + $ringkasan['qris'];

        // ambilDataStok + cekBatasMinimum: 5 bahan yang paling mendekati batas minimum
        $daftarStok = Stok::all()
            ->sortBy(fn ($stok) => $stok->batas_minimum > 0 ? $stok->jumlah / $stok->batas_minimum : PHP_INT_MAX)
            ->take(5);

        // Transaksi terbaru: 5 pembayaran terakhir hari ini
        $transaksiTerbaru = Pembayaran::with('pesanan.meja')
            ->whereDate('waktu_bayar', today())
            ->orderByDesc('waktu_bayar')
            ->limit(5)
            ->get();

        return view('owner.dashboard', [
            'ringkasan'        => $ringkasan,
            'daftarStok'       => $daftarStok,
            'transaksiTerbaru' => $transaksiTerbaru,
        ]);
    }
}