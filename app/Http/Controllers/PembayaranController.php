<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\Pesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PembayaranController extends Controller
{
    // ===== Halaman utama karyawan: daftar pesanan yang belum selesai =====
    // (sequence Pembayaran: pilihDaftarPesanan -> tampilkanDaftarPesanan)
    public function index()
    {
        // Ambil pesanan yang masih menunggu pembayaran atau sedang diproses, beserta meja dan menunya
        // Urutan FIFO: pesanan yang masuk lebih dulu tampil di atas
        $daftarPesanan = Pesanan::with(['meja', 'detail'])
            ->whereIn('status', ['menunggu pembayaran', 'diproses'])
            ->orderBy('id_pesanan')
            ->get();

        return view('karyawan.beranda', [
            // Pesanan dipisah menjadi dua kelompok sesuai statusnya
            'menungguBayar' => $daftarPesanan->where('status', 'menunggu pembayaran'),
            'diproses'      => $daftarPesanan->where('status', 'diproses'),
        ]);
    }

    // ===== Rincian pesanan + pilihan metode bayar =====
    // (sequence: pilihPesanan -> getRincianPembayaran -> tampilkanRincianDanMetodePembayaran)
    public function show(Pesanan $pesanan)
    {
        // Pesanan yang gosong atau sudah dihapus tidak bisa dibayar
        if ($pesanan->status === 'dibatalkan') {
            return redirect()->route('karyawan.beranda')
                ->with('gagal', "Pesanan #{$pesanan->id_pesanan} sudah dibatalkan. Minta pelanggan memesan ulang.");
        }

        // Pesanan yang sudah dibayar tidak boleh dibayar lagi
        if ($pesanan->status !== 'menunggu pembayaran') {
            return redirect()->route('karyawan.beranda')
                ->with('gagal', "Pesanan #{$pesanan->id_pesanan} sudah dibayar.");
        }

        // Hitungan 15 menit dimulai lagi, supaya pesanan tidak gosong saat kasir sedang memproses bayarnya
        $pesanan->touch();

        $pesanan->load(['meja', 'detail']);

        return view('karyawan.bayar', ['pesanan' => $pesanan]);
    }

    // ===== Simpan pembayaran (tunai atau QRIS) =====
    // (sequence: konfirmasiTunai / konfirmasiPembayaran -> insertPembayaran -> updateStatus diproses)
    public function store(Request $request, Pesanan $pesanan)
    {
        $data = $request->validate([
            'metode'    => ['required', Rule::in(['tunai', 'QRIS'])],
            // Nominal hanya wajib untuk tunai
            'nominal'   => ['required_if:metode,tunai', 'nullable', 'integer', 'min:0', 'max:99999999'],
            // QRIS: kasir wajib mencentang bahwa pembayaran sudah dicek di aplikasi Mojoo
            'cek_mojoo' => ['accepted_if:metode,QRIS'],
        ], [
            'metode.required'       => 'Pilih metode pembayaran.',
            'metode.in'             => 'Metode hanya boleh tunai atau QRIS.',
            'nominal.required_if'   => 'Isi uang yang diterima dari pelanggan.',
            'nominal.integer'       => 'Nominal harus berupa angka bulat.',
            'nominal.min'           => 'Nominal tidak boleh kurang dari 0.',
            'nominal.max'           => 'Nominal terlalu besar.',
            'cek_mojoo.accepted_if' => 'Centang dulu bahwa pembayaran QRIS sudah dicek di aplikasi Mojoo.',
        ]);

        // Simpan pembayaran dan ubah status pesanan dalam SATU transaksi
        $kembalian = DB::transaction(function () use ($pesanan, $data, $request) {
            // Kunci baris pesanan, supaya dua kasir tidak bisa membayar pesanan yang sama bersamaan
            $pesananTerkunci = Pesanan::whereKey($pesanan->id_pesanan)->lockForUpdate()->first();

            // Alt: pesanan sudah gosong atau dihapus
            if ($pesananTerkunci->status === 'dibatalkan') {
                throw ValidationException::withMessages(['metode' => 'Pesanan ini sudah dibatalkan.']);
            }

            // Alt: pesanan sudah dibayar
            if ($pesananTerkunci->status !== 'menunggu pembayaran') {
                throw ValidationException::withMessages(['metode' => 'Pesanan ini sudah dibayar.']);
            }

            $total = (int) $pesananTerkunci->total;

            if ($data['metode'] === 'tunai') {
                $nominal = (int) $data['nominal'];

                // Alt: nominal kurang
                if ($nominal < $total) {
                    throw ValidationException::withMessages([
                        'nominal' => 'Uang yang diterima kurang dari total (Rp' . number_format($total, 0, ',', '.') . ').',
                    ]);
                }

                $kembalian = $nominal - $total;      // hitungKembalian()
            } else {
                // QRIS: dibayar pas sesuai total, tidak ada kembalian
                $nominal = $total;
                $kembalian = 0;
            }

            Pembayaran::create([
                'id_pesanan'  => $pesananTerkunci->id_pesanan,
                'id_user'     => $request->user()->id_user,   // kasir yang sedang login
                'metode'      => $data['metode'],
                'nominal'     => $nominal,
                'kembalian'   => $kembalian,
                'waktu_bayar' => now(),
            ]);

            $pesananTerkunci->update(['status' => 'diproses']);

            return $kembalian;
        });

        $pesan = "Pembayaran pesanan #{$pesanan->id_pesanan} diterima.";
        if ($data['metode'] === 'tunai') {
            $pesan .= ' Kembalian Rp' . number_format($kembalian, 0, ',', '.') . '.';
        }
        $pesan .= ' Klik "Cetak struk" di bagian Sedang diproses.';

        return redirect()->route('karyawan.beranda')->with('sukses', $pesan);
    }

    // ===== Hapus pesanan yang tidak jadi (hanya yang BELUM dibayar) =====
    // Pesanannya tidak langsung hilang dari database: statusnya menjadi "dibatalkan",
    // supaya pelanggan masih bisa melihat keterangannya. Datanya terhapus sendiri setelah 30 hari.
    public function batalkan(Pesanan $pesanan)
    {
        // Syarat status ikut dicek di database, supaya pesanan yang baru saja dibayar kasir lain tidak ikut terhapus
        $berhasil = Pesanan::whereKey($pesanan->id_pesanan)
            ->where('status', 'menunggu pembayaran')
            ->update(['status' => 'dibatalkan']);

        if (! $berhasil) {
            return redirect()->route('karyawan.beranda')
                ->with('gagal', "Pesanan #{$pesanan->id_pesanan} tidak bisa dihapus karena sudah dibayar atau sudah dibatalkan.");
        }

        return redirect()->route('karyawan.beranda')
            ->with('sukses', "Pesanan #{$pesanan->id_pesanan} berhasil dihapus.");
    }

    // ===== Cetak struk kasir dan struk waiter (dua lembar sekaligus) =====
    public function cetakStruk(Pesanan $pesanan)
    {
        $pesanan->load(['meja', 'detail', 'pembayaran.kasir']);

        // Struk hanya untuk pesanan yang sudah dibayar
        if (! $pesanan->pembayaran) {
            return redirect()->route('karyawan.beranda')
                ->with('gagal', "Pesanan #{$pesanan->id_pesanan} belum dibayar, struk belum bisa dicetak.");
        }

        return view('karyawan.cetak-struk', ['pesanan' => $pesanan]);
    }

    // ===== Tandai pesanan selesai (sudah dibuat dan diantar) =====
    public function selesai(Pesanan $pesanan)
    {
        // Hanya pesanan yang sudah dibayar (diproses) yang bisa ditandai selesai
        if ($pesanan->status !== 'diproses') {
            return back()->with('gagal', "Pesanan #{$pesanan->id_pesanan} belum dibayar atau sudah selesai.");
        }

        $pesanan->update(['status' => 'selesai']);

        return back()->with('sukses', "Pesanan #{$pesanan->id_pesanan} ditandai selesai.");
    }
}