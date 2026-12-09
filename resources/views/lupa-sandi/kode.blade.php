@extends('layouts.lupa-sandi')

@section('judul', 'Masukkan Kode')

@section('form')
  <h2>Masukkan kode</h2>
  <p class="sub">Kode 6 angka sudah dikirim ke <b>{{ $emailSamar }}</b>. Cek juga folder spam.</p>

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

  <!-- Kirim ulang kode (kalau kode tidak masuk, salah 5 kali, atau kedaluwarsa) -->
  <form method="POST" action="{{ route('lupa.kirim.ulang') }}" class="form-lupa">
    @csrf
    <span>Belum menerima kode?</span>
    <button type="submit" class="tautan-tombol">Kirim ulang kode</button>
  </form>

  @auth
    <a href="{{ route('owner.sandi') }}" class="tautan-kecil">Batal, kembali ke Ubah Kata Sandi</a>
  @else
    <a href="{{ route('login') }}" class="tautan-kecil">Batal, kembali ke halaman masuk</a>
  @endauth
@endsection