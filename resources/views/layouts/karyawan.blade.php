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

    <!-- ===== Menu samping (sama untuk semua halaman karyawan) ===== -->
    <aside class="sidebar">
      <div class="merek">
        <img src="{{ asset('Aset/logo-saga.png') }}" alt="Logo Cafe Saga">
        <div><b>Cafe Saga</b><span>Karyawan</span></div>
      </div>
      <nav class="nav">
        <a href="{{ route('karyawan.beranda') }}" class="{{ request()->routeIs('karyawan.beranda', 'karyawan.bayar*') ? 'aktif' : '' }}"><i class="bi bi-receipt"></i>Pesanan Masuk</a>
        <a href="{{ route('karyawan.stok.keluar') }}" class="{{ request()->routeIs('karyawan.stok.*') ? 'aktif' : '' }}"><i class="bi bi-box-arrow-up"></i>Catat Stok Keluar</a>
        <a href="{{ route('karyawan.riwayat') }}" class="{{ request()->routeIs('karyawan.riwayat') ? 'aktif' : '' }}"><i class="bi bi-clock-history"></i>Riwayat Transaksi</a>
        <div class="pisah"></div>
        <a href="#" id="btnLogout"><i class="bi bi-box-arrow-left"></i>Logout</a>
      </nav>
      <div class="hiasan" aria-hidden="true"><span class="daun kiri-atas"></span></div>
    </aside>

    <!-- ===== Isi halaman (berbeda tiap halaman) ===== -->
    <main class="konten">
      @yield('isi')
    </main>
  </div>

  <!-- Pop up tambahan milik halaman tertentu -->
  @yield('popup')

  <!-- ===== Pop up konfirmasi logout (sesuai sequence Logout Karyawan) ===== -->
  <div class="overlay" id="popupLogout" role="dialog" aria-modal="true" aria-labelledby="judulLogout">
    <div class="modal">
      <h3 id="judulLogout">Keluar dari sistem?</h3>
      <p>Anda perlu login lagi untuk membuka halaman karyawan.</p>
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
    // supaya data (misalnya stok keluar) tidak tercatat dua kali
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