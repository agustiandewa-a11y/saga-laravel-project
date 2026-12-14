@extends('layouts.lupa-sandi')

@section('judul', 'Masukkan Kode')

@section('form')
  <h2>Masukkan kode</h2>
  <p class="sub">Kode 6 angka sudah dikirim ke <b>{{ $emailSamar }}</b>.</p>

  <!-- Batas waktu kode -->
  @if ($sudahLewat)
    <p class="batas-kode lewat">Kode sudah kedaluwarsa. Klik "Kirim ulang kode" untuk mendapat kode baru.</p>
  @else
    <p class="batas-kode">Kode berlaku sampai pukul <b>{{ $berlakuSampai }}</b>.</p>
  @endif

  <form method="POST" action="{{ route('lupa.cek') }}">
    @csrf

    <div class="field">
      <label for="kode">Kode verifikasi</label>
      <input type="text" id="kode" name="kode" class="input input-kode {{ $errors->any() ? 'salah' : '' }}"
             inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code"
             placeholder="000000" required autofocus>
    </div>

    <button type="submit" class="btn btn-utama">Verifikasi</button>
  </form>

  <!-- Kirim ulang kode: baru bisa diklik setelah hitungan mundur selesai -->
  <form method="POST" action="{{ route('lupa.kirim.ulang') }}" class="form-lupa">
    @csrf
    <span>Belum menerima kode?</span>
    <button type="submit" class="tautan-tombol" id="btnKirimUlang" @disabled($sisaJeda > 0)>Kirim ulang kode</button>
    <span class="hitung-mundur" id="hitungMundur" @if ($sisaJeda <= 0) hidden @endif>
      dalam <b id="detikJeda">{{ $sisaJeda }}</b> detik
    </span>
  </form>

  @auth
    <a href="{{ route('owner.sandi') }}" class="tautan-kecil">Batal, kembali ke Ubah Kata Sandi</a>
  @else
    <a href="{{ route('login') }}" class="tautan-kecil">Batal, kembali ke halaman masuk</a>
  @endauth

  <script>
    // Hitungan mundur tombol "Kirim ulang kode"
    (function () {
      let sisa = {{ (int) $sisaJeda }};
      const tombol = document.getElementById("btnKirimUlang");
      const kotak  = document.getElementById("hitungMundur");
      const angka  = document.getElementById("detikJeda");

      if (sisa <= 0) return;

      const jalan = setInterval(function () {
        sisa--;
        angka.textContent = sisa;

        // Waktu habis: sembunyikan hitungan dan aktifkan tombol
        if (sisa <= 0) {
          clearInterval(jalan);
          kotak.hidden = true;
          tombol.disabled = false;
        }
      }, 1000);
    })();
  </script>
@endsection