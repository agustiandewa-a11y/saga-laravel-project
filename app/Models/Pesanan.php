<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pesanan extends Model
{
    // Nama tabel di database
    protected $table = 'pesanan';

    // Kunci utama tabel
    protected $primaryKey = 'id_pesanan';

    // Kolom yang boleh diisi
    protected $fillable = [
        'id_meja',
        'nomor_meja',
        'nama_pelanggan',
        'waktu_pesan',
        'total',
        'status',
    ];

    // waktu_pesan dibaca sebagai tanggal-jam, supaya bisa diformat (contoh: 05/12/2026 14:30)
    protected $casts = [
        'waktu_pesan' => 'datetime',
    ];

    // Pesanan yang dihapus karyawan (dibatalkan) disimpan selama ini, setelah itu dihapus dari database
    public const HARI_SIMPAN_BATAL = 30;

    // Sudah 30 hari dibatalkan: dihapus dari database beserta rincian menunya (cascadeOnDelete).
    // Hanya pesanan "dibatalkan" yang dihapus, jadi transaksi dan laporan keuangan tidak tersentuh
    public static function hapusBatalLama(): void
    {
        static::where('status', 'dibatalkan')
            ->where('updated_at', '<', now()->subDays(self::HARI_SIMPAN_BATAL))
            ->delete();
    }

    // Relasi: satu pesanan milik SATU meja.
    // Kalau mejanya sudah dihapus owner, nomor meja diambil dari salinan di pesanan (nomor_meja),
    // jadi struk, transaksi, dan riwayat tetap menampilkan nomor mejanya.
    public function meja(): BelongsTo
    {
        return $this->belongsTo(Meja::class, 'id_meja', 'id_meja')
            ->withDefault(function (Meja $meja, Pesanan $pesanan) {
                $meja->nomor_meja = $pesanan->nomor_meja ?? '-';
            });
    }

    // Relasi: satu pesanan punya BANYAK baris detail (menu yang dipesan)
    public function detail(): HasMany
    {
        return $this->hasMany(DetailPesanan::class, 'id_pesanan', 'id_pesanan');
    }

    // Relasi: satu pesanan punya SATU pembayaran (diisi kasir)
    public function pembayaran(): HasOne
    {
        return $this->hasOne(Pembayaran::class, 'id_pesanan', 'id_pesanan');
    }
}