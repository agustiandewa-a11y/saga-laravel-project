@extends('layouts.lupa-sandi')

@section('judul', 'Lupa Kata Sandi')

@section('form')
  <h2>Lupa kata sandi</h2>
  <p class="sub">Masukkan username owner. Kode verifikasi akan dikirim ke email yang terdaftar.</p>

  <form method="POST" action="{{ route('lupa.kirim') }}">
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

    <button type="submit" class="btn btn-utama">Kirim kode</button>
  </form>

  <a href="{{ route('login') }}" class="tautan-kecil">Kembali ke halaman masuk</a>
@endsection