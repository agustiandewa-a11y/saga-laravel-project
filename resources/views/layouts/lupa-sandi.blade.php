<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>@yield('judul') - Cafe Saga</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;700&family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/style.css') }}?v={{ filemtime(public_path('css/style.css')) }}">
</head>
<body>
  <main class="login">

    <!-- ===== Panel kiri: identitas Cafe Saga ===== -->
    <section class="login-visual">
      <div class="merek">
        <img src="{{ asset('Aset/logo-saga.png') }}" alt="Logo Cafe Saga">
        <div><b>Cafe Saga</b></div>
      </div>

      <img class="s-raksasa" src="{{ asset('Aset/s-saga.png') }}" alt="" aria-hidden="true">

      <div class="teks">
        <h1>Racik hari ini dari sini.</h1>
      </div>
    </section>

    <!-- ===== Panel kanan: isi tiap langkah lupa kata sandi ===== -->
    <section class="login-form">
      <div class="form-box">

        <!-- Pesan berhasil (contoh: kode sudah dikirim) -->
        @if (session('sukses'))
          <div class="pesan-sukses" role="status">{{ session('sukses') }}</div>
        @endif

        <!-- Pesan kesalahan -->
        @if ($errors->any())
          <div class="pesan-error tampil" role="alert">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 8v5M12 16h.01"/></svg>
            <span>{{ $errors->first() }}</span>
          </div>
        @endif

        @yield('form')
      </div>
    </section>
  </main>

  <script>
    // Tombol Lihat / Sembunyikan untuk kolom kata sandi
    document.querySelectorAll(".lihat-sandi").forEach(function (tombol) {
      tombol.addEventListener("click", function () {
        const input = tombol.previousElementSibling;
        const tampil = input.type === "password";
        input.type = tampil ? "text" : "password";
        tombol.textContent = tampil ? "Sembunyikan" : "Lihat";
      });
    });
  </script>
</body>
</html>