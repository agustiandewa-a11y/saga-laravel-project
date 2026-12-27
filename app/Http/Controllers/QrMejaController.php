<?php

namespace App\Http\Controllers;

use App\Models\Meja;
use App\Models\Pesanan;
use Illuminate\Support\Facades\DB;

class QrMejaController extends Controller
{
    // Batas nomor meja (supaya kode QR tetap rapi, contoh MEJA-99)
    private const MAKS_MEJA = 99;

    // ===== Halaman QR meja: owner melihat, mencetak, menambah, dan menghapus meja =====
    public function index()
    {
        return view('owner.qr-meja', [
            // Diurutkan menurut nomor meja, supaya Meja 5 yang dibuat lagi tetap tampil setelah Meja 4
            'daftarMeja'      => Meja::all()->sortBy(fn ($meja) => (int) $meja->nomor_meja),
            // Nomor meja yang akan dibuat kalau tombol "Tambah meja" diklik
            'nomorBerikutnya' => $this->nomorBerikutnya(),
        ]);
    }

    // ===== Tambah meja baru (nomor dan kode QR dibuat otomatis) =====
    public function store()
    {
        if ($this->nomorBerikutnya() > self::MAKS_MEJA) {
            return back()->with('gagal', 'Jumlah meja sudah mencapai batas ' . self::MAKS_MEJA . ' meja.');
        }

        // Dibungkus transaksi dan dikunci, supaya kalau tombol diklik dua kali bersamaan
        // tidak terbuat dua meja dengan nomor yang sama
        $meja = DB::transaction(function () {
            Meja::lockForUpdate()->get();

            $nomor = $this->nomorBerikutnya();

            return Meja::create([
                'nomor_meja' => (string) $nomor,
                // Contoh: nomor 9 -> MEJA-09 (sama dengan format meja dari seeder)
                'kode_qr'    => 'MEJA-' . str_pad($nomor, 2, '0', STR_PAD_LEFT),
            ]);
        });

        // Kembali ke halaman QR Meja dan langsung bergulir ke kartu meja baru
        return redirect()->to(route('owner.qr') . '#meja-' . $meja->nomor_meja)
            ->with('sukses', "Meja {$meja->nomor_meja} berhasil ditambahkan. QR-nya siap dicetak.")
            ->with('meja_baru', $meja->id_meja);
    }

    // ===== Hapus meja (misalnya meja rusak atau cafe mengurangi jumlah meja) =====
    public function destroy(Meja $meja)
    {
        $terhapus = DB::transaction(function () use ($meja) {
            // Baris meja dikunci dulu, supaya tidak ada pesanan baru yang masuk saat meja sedang dihapus
            Meja::whereKey($meja->id_meja)->lockForUpdate()->first();

            // Masih ada pesanan yang belum dibayar atau masih dibuat: meja belum boleh dihapus.
            // Pesanan yang sudah selesai atau dibatalkan tidak menghalangi
            $masihDipakai = Pesanan::where('id_meja', $meja->id_meja)
                ->whereNotIn('status', ['selesai', 'dibatalkan'])
                ->exists();

            if ($masihDipakai) {
                return false;
            }

            // Pesanan lama tidak ikut terhapus: id_meja-nya menjadi kosong, nomor_meja-nya tetap tersimpan
            $meja->delete();

            return true;
        });

        if (! $terhapus) {
            return redirect()->route('owner.qr')
                ->with('gagal', "Meja {$meja->nomor_meja} belum bisa dihapus karena masih ada pesanan yang belum selesai.");
        }

        return redirect()->route('owner.qr')
            ->with('sukses', "Meja {$meja->nomor_meja} berhasil dihapus.");
    }

    // Nomor terkecil yang belum dipakai.
    // Contoh: meja 1 sampai 8 lengkap -> 9. Kalau Meja 5 dihapus -> 5.
    private function nomorBerikutnya(): int
    {
        $terpakai = Meja::pluck('nomor_meja')->map(fn ($nomor) => (int) $nomor)->all();

        $nomor = 1;
        while (in_array($nomor, $terpakai, true)) {
            $nomor++;
        }

        return $nomor;
    }
}