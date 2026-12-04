<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pembayaran extends Model
{
    // Nama tabel di database
    protected $table = 'pembayaran';

    // Kunci utama tabel
    protected $primaryKey = 'id_pembayaran';

    // Kolom yang boleh diisi (diisi oleh kasir di halaman karyawan)
    protected $fillable = [
        'id_pesanan',
        'id_user',
        'metode',
        'nominal',
        'kembalian',
        'waktu_bayar',
    ];

    protected $casts = [
        'waktu_bayar' => 'datetime',
    ];

    // Relasi: pembayaran ini untuk SATU pesanan
    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'id_pesanan', 'id_pesanan');
    }

    // Relasi: kasir (karyawan) yang menerima pembayaran
    public function kasir(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }
}