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
<body>
  <div class="layout">

    <!-- ===== Menu samping (sama untuk semua halaman owner) ===== -->
    <aside class="sidebar">
      <div class="merek">
        <img src="{{ asset('Aset/logo-saga.png') }}" alt="Logo Cafe Saga">
        <div><b>Cafe Saga</b><span>Owner</span></div>
      </div>
      <nav class="nav">
        <a href="{{ route('owner.dashboard') }}" class="{{ request()->routeIs('owner.dashboard') ? 'aktif' : '' }}"><i class="bi bi-grid"></i>Dashboard</a>
        <a href="{{ route('owner.transaksi') }}" class="{{ request()->routeIs('owner.transaksi') ? 'aktif' : '' }}"><i class="bi bi-receipt"></i>Daftar Transaksi</a>
        <a href="{{ route('owner.laporan') }}" class="{{ request()->routeIs('owner.laporan') ? 'aktif' : '' }}"><i class="bi bi-bar-chart"></i>Laporan Keuangan</a>
        <a href="{{ route('owner.menu.index') }}" class="{{ request()->routeIs('owner.menu.*') ? 'aktif' : '' }}"><i class="bi bi-cup-hot"></i>Kelola Menu</a>
        <a href="{{ route('owner.stok.index') }}" class="{{ request()->routeIs('owner.stok.*') ? 'aktif' : '' }}"><i class="bi bi-box-seam"></i>Kelola Stok</a>
        <a href="{{ route('owner.karyawan.index') }}" class="{{ request()->routeIs('owner.karyawan.*') ? 'aktif' : '' }}"><i class="bi bi-people"></i>Kelola Akun Karyawan</a>
        <a href="{{ route('owner.qr') }}" class="{{ request()->routeIs('owner.qr') ? 'aktif' : '' }}"><i class="bi bi-qr-code"></i>QR Meja</a>
        <div class="pisah"></div>
        <a href="{{ route('owner.sandi') }}" class="{{ request()->routeIs('owner.sandi*') ? 'aktif' : '' }}"><i class="bi bi-lock"></i>Ubah Kata Sandi</a>
        <a href="#" id="btnLogout"><i class="bi bi-box-arrow-left"></i>Logout</a>
      </nav>
      <div class="hiasan" aria-hidden="true"><span class="daun kiri-atas"></span></div>
    </aside>

    <!-- ===== Isi halaman (berbeda tiap halaman) ===== -->
    <main class="konten">
      @yield('isi')
    </main>
  </div>

  <!-- Pop up tambahan milik halaman tertentu (misalnya formulir menu) -->
  @yield('popup')

  <!-- ===== Pop up konfirmasi logout ===== -->
  <div class="overlay" id="popupLogout" role="dialog" aria-modal="true" aria-labelledby="judulLogout">
    <div class="modal">
      <h3 id="judulLogout">Keluar dari sistem?</h3>
      <p>Anda perlu login lagi untuk membuka dashboard.</p>
      <div class="tombol">
        <button type="button" class="btn btn-lembut" id="btnBatalLogout">Batal</button>
        <form method="POST" action="{{ route('logout') }}">
          @csrf
          <button type="submit" class="btn btn-utama">Ya, logout</button>
        </form>
      </div>
    </div>
  </div>

  <script>
    const popupLogout = document.getElementById("popupLogout");
    document.getElementById("btnLogout").addEventListener("click", function (e) {
      e.preventDefault();
      popupLogout.classList.add("tampil");
    });
    document.getElementById("btnBatalLogout").addEventListener("click", function () {
      popupLogout.classList.remove("tampil");
    });

    // Pengaman klik dobel: setiap formulir hanya bisa dikirim satu kali,
    // supaya data (misalnya stok masuk) tidak tercatat dua kali
    document.addEventListener("submit", function (e) {
      const formulir = e.target;
      if (e.defaultPrevented || formulir.method !== "post") return;

      if (formulir.dataset.terkirim === "1") {
        e.preventDefault();      // sudah dikirim, klik berikutnya diabaikan
        return;
      }
      formulir.dataset.terkirim = "1";
    });

    // Kalau halaman dibuka lagi lewat tombol Kembali di browser, formulir bisa dipakai lagi
    window.addEventListener("pageshow", function () {
      document.querySelectorAll("form").forEach(function (formulir) {
        delete formulir.dataset.terkirim;
      });
    });
  </script>

  <!-- JavaScript milik halaman tertentu -->
  @yield('script')
</body>
</html>