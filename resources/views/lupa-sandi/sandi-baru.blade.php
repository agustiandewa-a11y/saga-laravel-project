@extends('layouts.lupa-sandi')

@section('judul', 'Kata Sandi Baru')

@section('form')
  <h2>Buat kata sandi baru</h2>
  <p class="sub">Kode benar. Silakan buat kata sandi baru untuk akun owner.</p>

  <form method="POST" action="{{ route('lupa.simpan') }}">
    @csrf

    <div class="field">
      <label for="sandiBaru">Kata sandi baru</label>
      <div class="input-ikon">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
        <input type="password" id="sandiBaru" name="sandi_baru" autocomplete="new-password"
               placeholder="Minimal 8 karakter, huruf dan angka" required
               class="{{ $errors->any() ? 'salah' : '' }}">
        <button type="button" class="lihat-sandi">Lihat</button>
      </div>
    </div>

    <div class="field">
      <label for="sandiKonfirmasi">Ulangi kata sandi baru</label>
      <div class="input-ikon">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
        <input type="password" id="sandiKonfirmasi" name="sandi_baru_confirmation" autocomplete="new-password"
               placeholder="Ketik ulang kata sandi baru" required
               class="{{ $errors->any() ? 'salah' : '' }}">
        <button type="button" class="lihat-sandi">Lihat</button>
      </div>
    </div>

    <button type="submit" class="btn btn-utama">Simpan kata sandi baru</button>
  </form>
@endsection