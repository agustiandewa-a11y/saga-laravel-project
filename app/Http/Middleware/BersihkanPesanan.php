<?php

namespace App\Http\Middleware;

use App\Models\Pesanan;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BersihkanPesanan
{
    // Dijalankan setiap kali ada halaman yang dibuka (pelanggan, karyawan, atau owner).
    // Halaman Pesanan Masuk dimuat ulang tiap 30 detik, jadi pesanan gosong cepat hilang
    // tanpa perlu menjalankan program tambahan di server.
    public function handle(Request $request, Closure $next): Response
    {
        Pesanan::batalkanYangGosong();
        Pesanan::hapusBatalLama();

        return $next($request);
    }
}