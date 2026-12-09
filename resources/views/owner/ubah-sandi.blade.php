@extends('layouts.owner')

@section('judul', 'Ubah Kata Sandi')

@section('isi')
      <div class="atas">
        <div>
          <h1 class="judul-halaman">Ubah Kata Sandi</h1>
          <p class="tanggal">Ganti kata sandi akun {{ auth()->user()->username }}.</p>
        </div>
      </div>

      <!-- Pesan berhasil -->
      @if (session('sukses'))
        <div class="notif tampil" id="notif">{{ session('sukses') }}</div>
      @endif

      <section class="panel panel-form">
        <!-- Pesan salah isian -->
        @if ($errors->any())
          <div class="pesan-error tampil">
            <i class="bi bi-exclamation-circle"></i>
            <span>{{ $errors->first() }}</span>
          </div>
        @endif

        <form method="POST" action="{{ route('owner.sandi.simpan') }}">
          @csrf
          @method('PUT')

          <div class="field">
            <label for="sandiLama">Kata sandi lama</label>
            <div class="input-ikon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
              <input type="password" id="sandiLama" name="sandi_lama" autocomplete="current-password"
                     placeholder="Masukkan kata sandi lama" required
                     class="{{ $errors->has('sandi_lama') ? 'salah' : '' }}">
              <button type="button" class="lihat-sandi">Lihat</button>
            </div>
          </div>

          <div class="field">
            <label for="sandiBaru">Kata sandi baru</label>
            <div class="input-ikon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
              <input type="password" id="sandiBaru" name="sandi_baru" autocomplete="new-password"
                     placeholder="Minimal 8 karakter, huruf dan angka" required
                     class="{{ $errors->has('sandi_baru') ? 'salah' : '' }}">
              <button type="button" class="lihat-sandi">Lihat</button>
            </div>
          </div>

          <div class="field">
            <label for="sandiKonfirmasi">Ulangi kata sandi baru</label>
            <div class="input-ikon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
              <input type="password" id="sandiKonfirmasi" name="sandi_baru_confirmation" autocomplete="new-password"
                     placeholder="Ketik ulang kata sandi baru" required
                     class="{{ $errors->has('sandi_baru') ? 'salah' : '' }}">
              <button type="button" class="lihat-sandi">Lihat</button>
            </div>
          </div>

          <button type="submit" class="btn btn-utama">Simpan kata sandi</button>
        </form>

        <!-- Lupa kata sandi lama: kirim kode OTP ke email owner -->
        <form method="POST" action="{{ route('owner.lupa.kirim') }}" class="form-lupa">
          @csrf
          <span>Lupa kata sandi lama?</span>
          <button type="submit" class="tautan-tombol">Kirim kode ke email</button>
        </form>
      </section>
@endsection

@section('script')
  <script>
    // Tombol Lihat / Sembunyikan untuk tiap kolom kata sandi
    document.querySelectorAll(".lihat-sandi").forEach(function (tombol) {
      tombol.addEventListener("click", function () {
        const input = tombol.previousElementSibling;
        const tampil = input.type === "password";
        input.type = tampil ? "text" : "password";
        tombol.textContent = tampil ? "Sembunyikan" : "Lihat";
      });
    });

    // Notifikasi hijau hilang sendiri setelah 3 detik
    const notif = document.getElementById("notif");
    if (notif) {
      setTimeout(function () { notif.classList.remove("tampil"); }, 3000);
    }
  </script>
@endsection