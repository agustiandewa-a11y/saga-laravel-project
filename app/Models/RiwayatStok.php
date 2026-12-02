<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatStok extends Model
{
    protected $table = 'riwayat_stok';

    protected $primaryKey = 'id_riwayat';

    protected $fillable = [
        'id_stok',
        'id_user',
        'jenis',
        'jumlah',
        'tanggal',
        'keterangan',
    ];

    // Kolom tanggal dibaca sebagai tanggal (bisa diformat)
    protected function casts(): array
    {
        return [
            'tanggal' => 'datetime',
        ];
    }

    // Riwayat ini milik bahan yang mana
    public function stok(): BelongsTo
    {
        return $this->belongsTo(Stok::class, 'id_stok', 'id_stok');
    }

    // Riwayat ini dicatat oleh siapa (owner atau karyawan)
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }
}