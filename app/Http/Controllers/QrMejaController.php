<?php

namespace App\Http\Controllers;

use App\Models\Meja;
use Illuminate\Support\Facades\DB;

class QrMejaController extends Controller
{
    // Batas nomor meja (supaya kode QR tetap rapi, contoh MEJA-99)
    private const MAKS_MEJA = 99;

    // ===== Halaman QR meja: owner melihat dan mencetak QR untuk setiap meja =====
    public function index()
    {
        return view('owner.qr-meja', [
            'daftarMeja'      => Meja::orderBy('id_meja')->get(),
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

    // Nomor meja terbesar + 1 (contoh: meja 1 sampai 8 sudah ada -> 9)
    private function nomorBerikutnya(): int
    {
        $terbesar = Meja::pluck('nomor_meja')->map(fn ($nomor) => (int) $nomor)->max();

        return ((int) $terbesar) + 1;
    }
}