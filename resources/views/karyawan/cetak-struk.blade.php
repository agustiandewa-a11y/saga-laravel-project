<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Struk pesanan #{{ $pesanan->id_pesanan }} - Cafe Saga</title>
  <style>
    /* Ukuran kertas printer kasir 58 mm */
    @page { size: 58mm auto; margin: 0; }
    * { box-sizing: border-box; }
    body { margin: 0; background: #e9e9e9; font-family: "Courier New", monospace; font-size: 12px; color: #000; }

    .aksi-layar { text-align: center; padding: 14px; font-family: Arial, sans-serif; }
    .aksi-layar button, .aksi-layar a {
      display: inline-block; margin: 0 4px; padding: 8px 14px; border: 1px solid #123821; border-radius: 8px;
      background: #fff; color: #123821; font: inherit; font-weight: 600; text-decoration: none; cursor: pointer;
    }
    .aksi-layar button { background: #123821; color: #fff; }

    .struk { width: 58mm; margin: 0 auto 14px; padding: 4mm 3mm; background: #fff; }
    .tengah { text-align: center; }
    .judul { font-size: 15px; font-weight: bold; }
    .jenis { margin: 2px 0 6px; font-weight: bold; }
    .garis { border-top: 1px dashed #000; margin: 6px 0; }
    .baris { display: flex; justify-content: space-between; gap: 6px; }
    .catatan { padding-left: 10px; font-style: italic; }
    .meja-besar { margin: 6px 0 2px; font-size: 28px; font-weight: bold; text-align: center; }
    .nama-besar { margin-bottom: 6px; font-size: 18px; font-weight: bold; text-align: center; word-break: break-word; }
    .item-waiter { font-size: 14px; font-weight: bold; }

    /* Struk kasir dan struk waiter dicetak sebagai dua lembar terpisah */
    .potong { break-after: page; page-break-after: always; }

    @media print {
      body { background: #fff; }
      .aksi-layar { display: none; }
      .struk { margin: 0; }
    }
  </style>
</head>
<body>
  @php
    $bayar = $pesanan->pembayaran;
    $nama  = $pesanan->nama_pelanggan ?: '-';
    $rp    = fn ($angka) => 'Rp' . number_format($angka, 0, ',', '.');
  @endphp

  <!-- Tombol hanya tampil di layar, tidak ikut tercetak -->
  <div class="aksi-layar">
    <button type="button" onclick="window.print()">Cetak lagi</button>
    <a href="{{ route('karyawan.beranda') }}">Kembali ke Pesanan Masuk</a>
  </div>

  <!-- ===== Lembar 1: struk kasir (bukti pembayaran, lengkap dengan harga) ===== -->
  <div class="struk potong">
    <div class="tengah judul">CAFE SAGA</div>
    <div class="tengah jenis">STRUK KASIR</div>

    <div class="baris"><span>No. pesanan</span><span>#{{ $pesanan->id_pesanan }}</span></div>
    <div class="baris"><span>Tanggal</span><span>{{ $bayar->waktu_bayar->format('d/m/Y H:i') }}</span></div>
    <div class="baris"><span>Meja</span><span>{{ $pesanan->meja->nomor_meja }}</span></div>
    <div class="baris"><span>Atas nama</span><span>{{ $nama }}</span></div>
    <div class="baris"><span>Kasir</span><span>{{ $bayar->kasir->nama ?? '-' }}</span></div>

    <div class="garis"></div>

    @foreach ($pesanan->detail as $detail)
      <div>{{ $detail->menu->nama_menu ?? 'Menu sudah dihapus' }}</div>
      <div class="baris">
        <span>{{ $detail->jumlah }} x {{ $rp($detail->harga_jual) }}</span>
        <span>{{ $rp($detail->jumlah * $detail->harga_jual) }}</span>
      </div>
      @if ($detail->catatan)
        <div class="catatan">* {{ $detail->catatan }}</div>
      @endif
    @endforeach

    <div class="garis"></div>

    <div class="baris"><b>Total</b><b>{{ $rp($pesanan->total) }}</b></div>
    <div class="baris"><span>Metode</span><span>{{ $bayar->metode === 'QRIS' ? 'QRIS' : 'Tunai' }}</span></div>
    <div class="baris"><span>Dibayar</span><span>{{ $rp($bayar->nominal) }}</span></div>
    <div class="baris"><span>Kembalian</span><span>{{ $rp($bayar->kembalian) }}</span></div>

    <div class="garis"></div>
    <div class="tengah">Terima kasih</div>
  </div>

  <!-- ===== Lembar 2: struk waiter (untuk mengantar, tanpa harga) ===== -->
  <div class="struk">
    <div class="tengah judul">CAFE SAGA</div>
    <div class="tengah jenis">STRUK WAITER</div>

    <div class="meja-besar">MEJA {{ $pesanan->meja->nomor_meja }}</div>
    <div class="nama-besar">{{ $nama }}</div>

    <div class="baris">
      <span>#{{ $pesanan->id_pesanan }}</span>
      <span>Dipesan {{ $pesanan->waktu_pesan->format('H:i') }}</span>
    </div>

    <div class="garis"></div>

    @foreach ($pesanan->detail as $detail)
      <div class="item-waiter">{{ $detail->jumlah }}x {{ $detail->menu->nama_menu ?? 'Menu sudah dihapus' }}</div>
      @if ($detail->catatan)
        <div class="catatan">* {{ $detail->catatan }}</div>
      @endif
    @endforeach

    <div class="garis"></div>
    <div class="baris"><span>Kasir</span><span>{{ $bayar->kasir->nama ?? '-' }}</span></div>
  </div>

  <script>
    // Begitu halaman terbuka (setelah kasir klik Cetak struk), jendela cetak langsung muncul
    window.addEventListener("load", function () {
      window.print();
    });
  </script>
</body>
</html>