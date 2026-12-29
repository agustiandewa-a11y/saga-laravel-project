<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Masuk - Cafe Saga</title>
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

    <!-- ===== Panel kanan: formulir login ===== -->
    <section class="login-form">
      <div class="form-box">
                <h2>Silakan login untuk masuk ke sistem.</h2>
        <p class="sub">Untuk owner dan karyawan Cafe Saga.</p>

        <!-- Pesan berhasil (contoh: setelah kata sandi diganti lewat lupa kata sandi) -->
        @if (session('sukses'))
          <div class="pesan-sukses" role="status">{{ session('sukses') }}</div>
        @endif

        <!-- Pesan kesalahan dari server (muncul kalau login gagal) -->
        @if ($errors->any())
          <div class="pesan-error tampil" role="alert">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 8v5M12 16h.01"/></svg>
            <span>{{ $errors->first() }}</span>
          </div>
        @endif

        <!-- Formulir dikirim ke server (route login.proses) -->
        <form method="POST" action="{{ route('login.proses') }}">
          @csrf

          <div class="field">
            <label for="username">Username</label>
            <div class="input-ikon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>
              <input type="text" id="username" name="username" value="{{ old('username') }}"
                     placeholder="Masukkan username" autocomplete="username"
                     class="{{ $errors->any() ? 'salah' : '' }}" required>
            </div>
          </div>

          <div class="field">
            <label for="password">Password</label>
            <div class="input-ikon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
              <input type="password" id="password" name="password"
                     placeholder="Masukkan password" autocomplete="current-password"
                     class="{{ $errors->any() ? 'salah' : '' }}" required>
              <button type="button" class="lihat-sandi" id="lihatSandi">Lihat</button>
            </div>
          </div>

          <button type="submit" class="btn btn-utama">Masuk</button>
        </form>

        <!-- Lupa kata sandi: hanya muncul setelah akun OWNER gagal login -->
        @if (session('tampil_lupa'))
          <a href="{{ route('lupa.form') }}" class="tautan-kecil">Lupa kata sandi?</a>
        @endif
      </div>
    </section>
  </main>

  <script>
    // Tombol lihat / sembunyikan password (hanya tampilan, tidak ada data login di sini)
    const pass = document.getElementById("password");
    document.getElementById("lihatSandi").addEventListener("click", function () {
      const tampil = pass.type === "password";
      pass.type = tampil ? "text" : "password";
      this.textContent = tampil ? "Sembunyikan" : "Lihat";
    });
  </script>
</body>
</html>