<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>@yield('judul') - Cafe Saga</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;700&family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="{{ asset('css/style.css') }}?v={{ filemtime(public_path('css/style.css')) }}">
</head>
<body class="plg">
  <div class="plg-wadah">

    <!-- ===== Kepala halaman: logo, nomor meja, dan riwayat ===== -->
    <header class="plg-kepala">
      <div class="plg-merek">
        <img src="{{ asset('Aset/logo-saga.png') }}" alt="Logo Cafe Saga">
        <b>Cafe Saga</b>
      </div>
      <div class="plg-kanan">
        <!-- Tombol riwayat hanya muncul kalau pelanggan sudah pernah memesan dari perangkat ini -->
        @if (count(session('pesanan_saya', [])) > 0)
          <a href="{{ route('pelanggan.riwayat') }}" class="plg-meja plg-riwayat" aria-label="Riwayat pesanan"><i class="bi bi-clock-history"></i>Riwayat</a>
        @endif
        @if (session('meja'))
          <span class="plg-meja"><i class="bi bi-geo-alt"></i>Meja {{ session('meja.nomor') }}</span>
        @endif
      </div>
    </header>

    <!-- ===== Tahapan pemesanan (revisi dosen: arahan dari pesan sampai bayar) ===== -->
    @php
      // Urutan tahapan. Halaman mengirim nomor tahap aktif lewat @extends('layouts.pelanggan', ['langkah' => 1])
      // langkah 0 = tahapan tidak ditandai (contoh: halaman riwayat)
      $tahapan = ['Pilih menu', 'Kirim pesanan', 'Bayar di kasir', 'Pesanan dibuat'];
      $langkahAktif = $langkah ?? 1;
    @endphp
    <ol class="plg-tahapan" aria-label="Tahapan pemesanan">
      @foreach ($tahapan as $i => $namaTahap)
        <li class="{{ $i + 1 < $langkahAktif ? 'selesai' : '' }} {{ $i + 1 === $langkahAktif ? 'aktif' : '' }}"
            @if ($i + 1 === $langkahAktif) aria-current="step" @endif>
          <span class="plg-nomor">{{ $i + 1 }}</span>
          <span class="plg-nama-tahap">{{ $namaTahap }}</span>
        </li>
      @endforeach
    </ol>

    <!-- ===== Isi halaman ===== -->
    <main class="plg-isi">
      @yield('isi')
    </main>
  </div>

  <!-- Bagian bawah yang menempel (nanti dipakai tombol keranjang) -->
  @yield('bawah')

  @yield('script')
</body>
</html>