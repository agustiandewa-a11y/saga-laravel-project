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
    // Pesanan yang dibatalkan masih bisa dipulihkan selama ini (dalam jam)
    private const JAM_PULIH = 1;

    // ===== Halaman utama karyawan: daftar pesanan yang belum selesai =====
    // (sequence Pembayaran: pilihDaftarPesanan -> tampilkanDaftarPesanan)
    public function index()
    {
        // Pesanan yang sudah 30 hari dibatalkan dibuang dari database, supaya tidak menumpuk
        Pesanan::hapusBatalLama();

        // Ambil pesanan yang masih menunggu pembayaran atau sedang diproses, beserta meja dan menunya
        // Urutan FIFO: pesanan yang masuk lebih dulu tampil di atas
        $daftarPesanan = Pesanan::with(['meja', 'detail'])
            ->whereIn('status', ['menunggu pembayaran', 'diproses'])
            ->orderBy('id_pesanan')
            ->get();

        return view('karyawan.beranda', [
            // Pesanan dipisah menjadi dua kelompok sesuai statusnya
            'menungguBayar'  => $daftarPesanan->where('status', 'menunggu pembayaran'),
            'diproses'       => $daftarPesanan->where('status', 'diproses'),
            // Pesanan yang dihapus karyawan dalam 1 jam terakhir, masih bisa dipulihkan
            'baruDibatalkan' => $this->masihBisaDipulihkan()
                ->with(['meja', 'detail'])
                ->orderByDesc('updated_at')
                ->get(),
        ]);
    }

    // Dasar pencarian: pesanan "dibatalkan" yang belum lewat 1 jam
    // (updated_at = waktu pesanan itu dibatalkan)
    private function masihBisaDipulihkan()
    {
        return Pesanan::where('status', 'dibatalkan')
            ->where('updated_at', '>=', now()->subHours(self::JAM_PULIH));
    }

    // ===== Rincian pesanan + pilihan metode bayar =====
    // (sequence: pilihPesanan -> getRincianPembayaran -> tampilkanRincianDanMetodePembayaran)
    public function show(Pesanan $pesanan)
    {
        // Pesanan yang sudah dihapus (dibatalkan) tidak bisa dibayar
        if ($pesanan->status === 'dibatalkan') {
            return redirect()->route('karyawan.beranda')
                ->with('gagal', "Pesanan #{$pesanan->id_pesanan} sudah dibatalkan. Klik Pulihkan dulu kalau pelanggannya mau membayar.");
        }

        // Pesanan yang sudah dibayar tidak boleh dibayar lagi
        if ($pesanan->status !== 'menunggu pembayaran') {
            return redirect()->route('karyawan.beranda')
                ->with('gagal', "Pesanan #{$pesanan->id_pesanan} sudah dibayar.");
        }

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

            // Alt: pesanan sudah dihapus (dibatalkan) karyawan lain
            if ($pesananTerkunci->status === 'dibatalkan') {
                throw ValidationException::withMessages(['metode' => 'Pesanan ini sudah dibatalkan. Pulihkan dulu di halaman Pesanan Masuk.']);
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
    // Karyawan sendiri yang menentukan kapan pesanan dihapus, tidak ada batas waktu otomatis.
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

    // ===== Pulihkan pesanan yang terlanjur dibatalkan =====
    // Dipakai kalau pelanggannya ternyata datang ke kasir, atau karyawan salah klik Hapus.
    // Statusnya kembali "menunggu pembayaran", bisa dilakukan sampai 1 jam setelah dihapus
    public function pulihkan(Pesanan $pesanan)
    {
        $berhasil = $this->masihBisaDipulihkan()
            ->whereKey($pesanan->id_pesanan)
            ->update(['status' => 'menunggu pembayaran']);

        if (! $berhasil) {
            return redirect()->route('karyawan.beranda')
                ->with('gagal', "Pesanan #{$pesanan->id_pesanan} tidak bisa dipulihkan. Minta pelanggan memesan ulang.");
        }

        return redirect()->route('karyawan.beranda')
            ->with('sukses', "Pesanan #{$pesanan->id_pesanan} dipulihkan. Silakan proses pembayarannya.");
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