<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LaporanController extends Controller
{
    // ===== Laporan keuangan per bulan (sesuai sequence Laporan Keuangan) =====
    public function index(Request $request)
    {
        $request->validate([
            'periode' => ['nullable', 'date_format:Y-m'],
        ]);

        // pilihPeriode: kalau owner belum memilih, pakai bulan ini
        $periode = $request->query('periode') ?: now()->format('Y-m');
        // Tanggalnya ditulis "-01". Kalau tidak ditulis, Carbon memakai tanggal hari ini,
        // jadi "2026-11" yang dibuka tanggal 31 dibaca 31 November lalu bergeser ke Desember
        $mulai   = Carbon::createFromFormat('Y-m-d', $periode . '-01')->startOfMonth();
        $akhir   = $mulai->copy()->endOfMonth();

        // getPenjualanByPeriode: rincian per menu dari pesanan yang SUDAH DIBAYAR pada bulan itu.
        // Nama dan harga diambil dari detail_pesanan (tersalin saat dipesan), bukan dari tabel menu,
        // jadi menu yang sudah dihapus owner tetap muncul di laporan bulan itu.
        $rincianMenu = $this->penjualanDibayar($mulai, $akhir)
            ->groupBy('d.nama_menu')
            ->selectRaw('d.nama_menu, SUM(d.jumlah) as terjual, SUM(d.harga_jual * d.jumlah) as penjualan, SUM(d.harga_dasar * d.jumlah) as modal')
            ->get()
            ->map(function ($baris) {
                $baris->laba = $baris->penjualan - $baris->modal;
                return $baris;
            })
            ->sortByDesc('laba')
            ->values();

        // Cara bayar: jumlah transaksi dan nilai untuk tunai dan QRIS
        $metode = DB::table('pembayaran as b')
            ->join('pesanan as p', 'p.id_pesanan', '=', 'b.id_pesanan')
            ->whereBetween('b.waktu_bayar', [$mulai, $akhir])
            ->groupBy('b.metode')
            ->selectRaw('b.metode, COUNT(*) as jumlah, SUM(p.total) as nilai')
            ->get()
            ->keyBy('metode');

        // hitungRekap(): total penjualan, modal, dan laba
        $rekap = [
            'penjualan' => $rincianMenu->sum('penjualan'),
            'modal'     => $rincianMenu->sum('modal'),
            'laba'      => $rincianMenu->sum('laba'),
            'transaksi' => $metode->sum('jumlah'),
            'tunai'     => (float) ($metode['tunai']->nilai ?? 0),
            'qris'      => (float) ($metode['QRIS']->nilai ?? 0),
            'jmlTunai'  => (int) ($metode['tunai']->jumlah ?? 0),
            'jmlQris'   => (int) ($metode['QRIS']->jumlah ?? 0),
        ];

        return view('owner.laporan', [
            'periode'      => $periode,
            'namaPeriode'  => $mulai->locale('id')->translatedFormat('F Y'),
            'pilihanBulan' => $this->pilihanBulan(),
            'rincianMenu'  => $rincianMenu,
            'rekap'        => $rekap,
            'labaBulanan'  => $this->labaEnamBulan($mulai, $akhir),
        ]);
    }

    // Dasar pencarian: detail pesanan yang pesanannya sudah dibayar pada rentang tanggal tertentu
    private function penjualanDibayar(Carbon $mulai, Carbon $akhir)
    {
        return DB::table('detail_pesanan as d')
            ->join('pembayaran as b', 'b.id_pesanan', '=', 'd.id_pesanan')
            ->whereBetween('b.waktu_bayar', [$mulai, $akhir]);
    }

    // Laba 6 bulan terakhir (sampai bulan yang dipilih) untuk grafik batang
    private function labaEnamBulan(Carbon $mulai, Carbon $akhir): array
    {
        $awal = $mulai->copy()->subMonths(5);

        $labaPerBulan = $this->penjualanDibayar($awal, $akhir)
            ->selectRaw("DATE_FORMAT(b.waktu_bayar, '%Y-%m') as bulan, SUM((d.harga_jual - d.harga_dasar) * d.jumlah) as laba")
            ->groupBy('bulan')
            ->pluck('laba', 'bulan');

        $hasil = [];
        for ($i = 0; $i < 6; $i++) {
            $bulan = $awal->copy()->addMonths($i);
            $hasil[] = [
                'kode' => $bulan->format('Y-m'),
                'nama' => $bulan->locale('id')->translatedFormat('M'),
                'laba' => (float) ($labaPerBulan[$bulan->format('Y-m')] ?? 0),
            ];
        }

        return $hasil;
    }

    // Pilihan bulan di filter: 12 bulan terakhir
    private function pilihanBulan(): array
    {
        $hasil = [];
        for ($i = 0; $i < 12; $i++) {
            $bulan = now()->startOfMonth()->subMonths($i);
            $hasil[$bulan->format('Y-m')] = $bulan->locale('id')->translatedFormat('F Y');
        }

        return $hasil;
    }
}