<?php

namespace App\Http\Controllers;

use App\Models\Meja;

class QrMejaController extends Controller
{
    // ===== Halaman QR meja: owner melihat dan mencetak QR untuk setiap meja =====
    public function index()
    {
        return view('owner.qr-meja', [
            'daftarMeja' => Meja::orderBy('id_meja')->get(),
        ]);
    }
}