@extends('layouts.owner')

@section('judul', 'Kelola Akun Karyawan')

@section('isi')
      <div class="atas">
        <div>
          <h1 class="judul-halaman">Kelola Akun Karyawan</h1>
          <p class="tanggal">Tambah akun, ubah data, reset kata sandi, dan atur status karyawan.</p>
        </div>
        <button type="button" class="btn btn-utama btn-auto" id="btnTambah"><i class="bi bi-plus-lg"></i>Tambah akun</button>
      </div>

      <!-- Pesan hasil tambah / edit (dikirim dari controller) -->
      @if (session('sukses'))
        <div class="notif tampil" id="notif">{{ session('sukses') }}</div>
      @endif

      <!-- Tabel daftar akun karyawan (data dari database) -->
      <section class="panel">
        <table class="tabel">
          <thead>
            <tr>
              <th>No</th>
              <th>Nama</th>
              <th>Username</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($daftarKaryawan as $karyawan)
              <tr>
                <td>{{ $daftarKaryawan->firstItem() + $loop->index }}</td>
                <td><b>{{ $karyawan->nama }}</b></td>
                <td>{{ $karyawan->username }}</td>
                <td><span class="status {{ $karyawan->status === 'aktif' ? 'ada' : 'habis' }}">{{ ucfirst($karyawan->status) }}</span></td>
                <td>
                  <button type="button" class="btn-kecil btn-edit"
                    data-url="{{ route('owner.karyawan.update', $karyawan) }}"
                    data-id="{{ $karyawan->id_user }}"
                    data-nama="{{ $karyawan->nama }}"
                    data-username="{{ $karyawan->username }}"
                    data-status="{{ $karyawan->status }}"><i class="bi bi-pencil"></i>Edit</button>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="5" class="kosong">Belum ada akun karyawan. Klik "Tambah akun" untuk mulai.</td>
              </tr>
            @endforelse
          </tbody>
        </table>

        <!-- Pindah halaman tabel (10 akun per halaman) -->
        <div class="halaman-tabel">
          <span>Menampilkan {{ $daftarKaryawan->firstItem() ?? 0 }}-{{ $daftarKaryawan->lastItem() ?? 0 }} dari {{ $daftarKaryawan->total() }} akun</span>

          @if ($daftarKaryawan->lastPage() > 1)
            <div class="tombol-halaman">
              @if ($daftarKaryawan->onFirstPage())
                <span class="btn-kecil mati"><i class="bi bi-chevron-left"></i></span>
              @else
                <a class="btn-kecil" href="{{ $daftarKaryawan->previousPageUrl() }}" aria-label="Halaman sebelumnya"><i class="bi bi-chevron-left"></i></a>
              @endif

              @for ($h = 1; $h <= $daftarKaryawan->lastPage(); $h++)
                <a class="btn-kecil {{ $h === $daftarKaryawan->currentPage() ? 'aktif' : '' }}" href="{{ $daftarKaryawan->url($h) }}">{{ $h }}</a>
              @endfor

              @if ($daftarKaryawan->hasMorePages())
                <a class="btn-kecil" href="{{ $daftarKaryawan->nextPageUrl() }}" aria-label="Halaman berikutnya"><i class="bi bi-chevron-right"></i></a>
              @else
                <span class="btn-kecil mati"><i class="bi bi-chevron-right"></i></span>
              @endif
            </div>
          @endif
        </div>
      </section>
@endsection

@section('popup')
  @php
    // Kalau isian formulir salah, formulir dibuka lagi dengan isian sebelumnya
    $sedangEdit = old('id_edit') !== null && old('id_edit') !== '';
  @endphp

  <!-- ===== Pop up formulir tambah / edit akun ===== -->
  <div class="overlay {{ $errors->any() ? 'tampil' : '' }}" id="popupForm" role="dialog" aria-modal="true" aria-labelledby="judulForm">
    <div class="modal">
      <h3 id="judulForm">{{ $sedangEdit ? 'Edit akun karyawan' : 'Tambah akun karyawan' }}</h3>

      @if ($errors->any())
        <div class="pesan-error tampil" id="pesanError">
          <i class="bi bi-exclamation-circle"></i>
          <span>{{ $errors->first() }}</span>
        </div>
      @endif

      <form method="POST" id="formAkun"
        action="{{ $sedangEdit ? route('owner.karyawan.update', old('id_edit')) : route('owner.karyawan.store') }}">
        @csrf
        <input type="hidden" name="_method" id="inputMethod" value="{{ $sedangEdit ? 'PUT' : 'POST' }}">
        <input type="hidden" name="id_edit" id="inputIdEdit" value="{{ old('id_edit') }}">

        <div class="field">
          <label for="inputNama">Nama</label>
          <input type="text" name="nama" id="inputNama" class="input" maxlength="100" required
            value="{{ old('nama') }}" placeholder="contoh: Yufita">
        </div>
        <div class="field">
          <label for="inputUsername">Username</label>
          <input type="text" name="username" id="inputUsername" class="input" maxlength="50" required
            value="{{ old('username') }}" placeholder="huruf kecil tanpa spasi, contoh: yufita" autocomplete="off">
        </div>
        <div class="field">
          <label for="inputSandi" id="labelSandi">{{ $sedangEdit ? 'Kata sandi baru' : 'Kata sandi awal' }}</label>
          <input type="password" name="sandi" id="inputSandi" class="input" maxlength="100" autocomplete="new-password"
            placeholder="{{ $sedangEdit ? 'Kosongkan jika tidak diganti' : 'Minimal 8 karakter, huruf dan angka' }}">
          <p class="bantuan" id="bantuanSandi">{{ $sedangEdit ? 'Isi hanya kalau karyawan lupa kata sandi.' : 'Beri tahu karyawan, lalu minta ia menggantinya sendiri.' }}</p>
        </div>
        <div class="field">
          <label for="inputStatus">Status</label>
          <select name="status" id="inputStatus" class="input">
            <option value="aktif" @selected(old('status', 'aktif') === 'aktif')>Aktif</option>
            <option value="nonaktif" @selected(old('status') === 'nonaktif')>Nonaktif (tidak bisa login)</option>
          </select>
        </div>

        <div class="tombol">
          <button type="button" class="btn btn-lembut" id="btnBatalForm">Batal</button>
          <button type="submit" class="btn btn-utama">Simpan</button>
        </div>
      </form>
    </div>
  </div>
@endsection

@section('script')
  <script>
    const popupForm    = document.getElementById("popupForm");
    const formAkun     = document.getElementById("formAkun");
    const judulForm    = document.getElementById("judulForm");
    const inputMethod  = document.getElementById("inputMethod");
    const inputIdEdit  = document.getElementById("inputIdEdit");
    const inputSandi   = document.getElementById("inputSandi");
    const labelSandi   = document.getElementById("labelSandi");
    const bantuanSandi = document.getElementById("bantuanSandi");

    function hapusPesanError() {
      const pesan = document.getElementById("pesanError");
      if (pesan) pesan.remove();
    }

    // ===== Tambah: formulir kosong, kata sandi awal wajib =====
    document.getElementById("btnTambah").addEventListener("click", function () {
      formAkun.action   = "{{ route('owner.karyawan.store') }}";
      inputMethod.value = "POST";
      inputIdEdit.value = "";
      formAkun.nama.value     = "";
      formAkun.username.value = "";
      formAkun.status.value   = "aktif";
      inputSandi.value        = "";
      inputSandi.required     = true;
      inputSandi.placeholder  = "Minimal 8 karakter, huruf dan angka";
      labelSandi.textContent   = "Kata sandi awal";
      bantuanSandi.textContent = "Beri tahu karyawan, lalu minta ia menggantinya sendiri.";
      judulForm.textContent = "Tambah akun karyawan";
      hapusPesanError();
      popupForm.classList.add("tampil");
    });

    // ===== Edit: formulir diisi data akun, kata sandi boleh dikosongkan =====
    document.querySelectorAll(".btn-edit").forEach(function (tombol) {
      tombol.addEventListener("click", function () {
        const d = tombol.dataset;
        formAkun.action   = d.url;
        inputMethod.value = "PUT";
        inputIdEdit.value = d.id;
        formAkun.nama.value     = d.nama;
        formAkun.username.value = d.username;
        formAkun.status.value   = d.status;
        inputSandi.value        = "";
        inputSandi.required     = false;
        inputSandi.placeholder  = "Kosongkan jika tidak diganti";
        labelSandi.textContent   = "Kata sandi baru";
        bantuanSandi.textContent = "Isi hanya kalau karyawan lupa kata sandi.";
        judulForm.textContent = "Edit akun karyawan";
        hapusPesanError();
        popupForm.classList.add("tampil");
      });
    });

    document.getElementById("btnBatalForm").addEventListener("click", function () {
      popupForm.classList.remove("tampil");
    });

    // Kata sandi wajib saat tambah (termasuk saat formulir dibuka ulang karena error)
    inputSandi.required = inputMethod.value === "POST";

    const notif = document.getElementById("notif");
    if (notif) {
      setTimeout(function () { notif.classList.remove("tampil"); }, 3000);
    }
  </script>
@endsection