<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;

class RiwayatTransaksiController extends Controller
{
    private const PER_HALAMAN = 10;

    // ===== Riwayat transaksi HARI INI untuk kasir =====
    // Supaya kasir bisa mencocokkan uang di laci saat tutup toko
    public function index()
    {
        // Dasar query: semua pembayaran hari ini
        $dasar = Pembayaran::query()->whereDate('pembayaran.waktu_bayar', today());

        // Ringkasan per metode bayar: jumlah transaksi dan total uangnya
        $perMetode = (clone $dasar)
            ->join('pesanan', 'pesanan.id_pesanan', '=', 'pembayaran.id_pesanan')
            ->selectRaw('pembayaran.metode, COUNT(*) as jumlah, SUM(pesanan.total) as nilai')
            ->groupBy('pembayaran.metode')
            ->get()
            ->keyBy('metode');

        $ringkasan = [
            'jumlahTunai' => (int) ($perMetode['tunai']->jumlah ?? 0),
            'nilaiTunai'  => (int) ($perMetode['tunai']->nilai ?? 0),
            'jumlahQris'  => (int) ($perMetode['QRIS']->jumlah ?? 0),
            'nilaiQris'   => (int) ($perMetode['QRIS']->nilai ?? 0),
        ];
        $ringkasan['jumlahSemua'] = $ringkasan['jumlahTunai'] + $ringkasan['jumlahQris'];
        $ringkasan['nilaiSemua']  = $ringkasan['nilaiTunai'] + $ringkasan['nilaiQris'];

        // Daftar transaksi beserta meja, rincian menu, dan kasirnya (terbaru di atas)
        $daftarTransaksi = (clone $dasar)
            ->with(['pesanan.meja', 'pesanan.detail.menu', 'kasir'])
            ->orderByDesc('pembayaran.waktu_bayar')
            ->paginate(self::PER_HALAMAN);

        return view('karyawan.riwayat', [
            'daftarTransaksi' => $daftarTransaksi,
            'ringkasan'       => $ringkasan,
        ]);
    }
}