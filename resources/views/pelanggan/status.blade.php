{{-- Pesanan yang dibatalkan: tahapan di atas halaman tidak ditandai (langkah 0) --}}
@extends('layouts.pelanggan', ['langkah' => $pesanan->status === 'dibatalkan' ? 0 : $langkah])

@section('judul', 'Status pesanan')

@section('isi')
      @php
        // Tulisan dan warna label untuk setiap status pesanan
        $infoStatus = [
          'menunggu pembayaran' => ['label' => 'Menunggu pembayaran', 'kelas' => 'metode tunai', 'pesan' => "Tunjukkan nomor pesanan #{$pesanan->id_pesanan} ke kasir, lalu bayar tunai atau QRIS sebelum pukul {$pesanan->batasBayar()->format('H.i')}. Lewat dari itu, pesanan dibatalkan otomatis."],
          'diproses'            => ['label' => 'Sedang dibuat',       'kelas' => 'status ada',   'pesan' => 'Pembayaran sudah diterima. Pesananmu sedang dibuat.'],
          'selesai'             => ['label' => 'Selesai',             'kelas' => 'status ada',   'pesan' => 'Pesanan sudah selesai. Selamat menikmati.'],
          'dibatalkan'          => ['label' => 'Dibatalkan',          'kelas' => 'status habis', 'pesan' => 'Pesanan ini dibatalkan karena belum dibayar. Kalau masih mau, silakan pesan ulang.'],
        ][$pesanan->status];
      @endphp

      <div class="plg-sapa">
        <h1>Pesanan #{{ $pesanan->id_pesanan }}</h1>
        <p>Meja {{ $pesanan->meja->nomor_meja }}, dipesan {{ $pesanan->waktu_pesan->format('d/m/Y H:i') }}</p>
      </div>

      @if (session('sukses'))
        <div class="notif tampil" id="notif">{{ session('sukses') }}</div>
      @endif
      @if (session('gagal'))
        <div class="pesan-error tampil"><i class="bi bi-exclamation-circle"></i><span>{{ session('gagal') }}</span></div>
      @endif

      <!-- ===== Status pesanan saat ini ===== -->
      <div class="plg-total">
        <span>Status</span>
        <span class="{{ $infoStatus['kelas'] }}">{{ $infoStatus['label'] }}</span>
      </div>
      <p class="bantuan">{{ $infoStatus['pesan'] }}</p>

      <!-- ===== Daftar menu yang dipesan (harga dari detail_pesanan, bukan harga menu sekarang) ===== -->
      <div class="plg-kelompok">
        <h2>Rincian pesanan</h2>
        <ul class="plg-daftar">
          @foreach ($pesanan->detail as $detail)
            <li>
              <div>
                <b>{{ $detail->jumlah }}x {{ $detail->nama_menu }}</b>
                @if ($detail->catatan)
                  <small>Catatan: {{ $detail->catatan }}</small>
                @endif
              </div>
              <span class="plg-harga">Rp{{ number_format($detail->harga_jual * $detail->jumlah, 0, ',', '.') }}</span>
            </li>
          @endforeach
        </ul>
      </div>

      <div class="plg-total">
        <span>Total</span>
        <b>Rp{{ number_format($pesanan->total, 0, ',', '.') }}</b>
      </div>

      <!-- Tombol struk hanya muncul setelah kasir mencatat pembayaran -->
      @if ($pesanan->pembayaran)
        <a href="{{ route('pelanggan.struk', $pesanan) }}" class="btn btn-utama">
          <i class="bi bi-receipt"></i>Lihat struk
        </a>
      @endif

      <!-- Status diubah oleh kasir, jadi pelanggan cukup memuat ulang halaman ini -->
      @if ($pesanan->status !== 'dibatalkan')
        <a href="{{ route('pelanggan.status', $pesanan) }}" class="btn btn-lembut plg-lebar">
          <i class="bi bi-arrow-clockwise"></i>Cek status terbaru
        </a>
      @endif

      <a href="{{ route('pelanggan.riwayat') }}" class="plg-tautan"><i class="bi bi-clock-history"></i>Riwayat pesanan</a>
      @if (session('meja'))
        <a href="{{ route('pelanggan.menu', session('meja.kode')) }}" class="plg-tautan"><i class="bi bi-arrow-left"></i>Pesan menu lain</a>
      @endif
@endsection

@section('script')
  <script>
    const notif = document.getElementById("notif");
    if (notif) {
      setTimeout(function () { notif.classList.remove("tampil"); }, 3000);
    }
  </script>
@endsection