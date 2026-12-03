@extends('layouts.owner')

@section('judul', 'Kelola Menu')

@section('isi')
      <div class="atas">
        <div>
          <h1 class="judul-halaman">Kelola Menu</h1>
          <p class="tanggal">Tambah, ubah, dan hapus menu Cafe Saga.</p>
        </div>
        <button type="button" class="btn btn-utama btn-auto" id="btnTambah"><i class="bi bi-plus-lg"></i>Tambah menu</button>
      </div>

      <!-- Pesan hasil tambah / edit / hapus (dikirim dari controller) -->
      @if (session('sukses'))
        <div class="notif tampil" id="notif">{{ session('sukses') }}</div>
      @endif
      @if (session('gagal'))
        <div class="pesan-error tampil"><i class="bi bi-exclamation-circle"></i><span>{{ session('gagal') }}</span></div>
      @endif

      <!-- Tabel daftar menu (data dari database) -->
      <section class="panel">
        <table class="tabel">
          <thead>
            <tr>
              <th>No</th>
              <th>Nama menu</th>
              <th>Kategori</th>
              <th>Harga dasar</th>
              <th>Harga jual</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($daftarMenu as $menu)
              <tr>
                <td>{{ $daftarMenu->firstItem() + $loop->index }}</td>
                <td><b>{{ $menu->nama_menu }}</b></td>
                <td>{{ $menu->kategori->nama_kategori }}</td>
                <td>Rp{{ number_format($menu->harga_dasar, 0, ',', '.') }}</td>
                <td>Rp{{ number_format($menu->harga_jual, 0, ',', '.') }}</td>
                <td><span class="status {{ $menu->status === 'tersedia' ? 'ada' : 'habis' }}">{{ ucfirst($menu->status) }}</span></td>
                <td>
                  <button type="button" class="btn-kecil btn-edit"
                    data-url="{{ route('owner.menu.update', $menu) }}"
                    data-id="{{ $menu->id_menu }}"
                    data-nama="{{ $menu->nama_menu }}"
                    data-kategori="{{ $menu->id_kategori }}"
                    data-dasar="{{ (int) $menu->harga_dasar }}"
                    data-jual="{{ (int) $menu->harga_jual }}"
                    data-status="{{ $menu->status }}"><i class="bi bi-pencil"></i>Edit</button>
                  <button type="button" class="btn-kecil hapus btn-hapus"
                    data-url="{{ route('owner.menu.destroy', $menu) }}"
                    data-nama="{{ $menu->nama_menu }}"><i class="bi bi-trash"></i>Hapus</button>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="7" class="kosong">Belum ada menu. Klik "Tambah menu" untuk mulai mengisi.</td>
              </tr>
            @endforelse
          </tbody>
        </table>

        <!-- Pindah halaman tabel (10 menu per halaman) -->
        <div class="halaman-tabel">
          <span>Menampilkan {{ $daftarMenu->firstItem() ?? 0 }}-{{ $daftarMenu->lastItem() ?? 0 }} dari {{ $daftarMenu->total() }} menu</span>

          @if ($daftarMenu->lastPage() > 1)
            <div class="tombol-halaman">
              @if ($daftarMenu->onFirstPage())
                <span class="btn-kecil mati"><i class="bi bi-chevron-left"></i></span>
              @else
                <a class="btn-kecil" href="{{ $daftarMenu->previousPageUrl() }}" aria-label="Halaman sebelumnya"><i class="bi bi-chevron-left"></i></a>
              @endif

              @for ($h = 1; $h <= $daftarMenu->lastPage(); $h++)
                <a class="btn-kecil {{ $h === $daftarMenu->currentPage() ? 'aktif' : '' }}" href="{{ $daftarMenu->url($h) }}">{{ $h }}</a>
              @endfor

              @if ($daftarMenu->hasMorePages())
                <a class="btn-kecil" href="{{ $daftarMenu->nextPageUrl() }}" aria-label="Halaman berikutnya"><i class="bi bi-chevron-right"></i></a>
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

  <!-- ===== Pop up formulir tambah / edit menu ===== -->
  <div class="overlay {{ $errors->any() ? 'tampil' : '' }}" id="popupForm" role="dialog" aria-modal="true" aria-labelledby="judulForm">
    <div class="modal">
      <h3 id="judulForm">{{ $sedangEdit ? 'Edit menu' : 'Tambah menu' }}</h3>

      @if ($errors->any())
        <div class="pesan-error tampil" id="pesanError">
          <i class="bi bi-exclamation-circle"></i>
          <span>{{ $errors->first() }}</span>
        </div>
      @endif

      <form method="POST" id="formMenu"
        action="{{ $sedangEdit ? route('owner.menu.update', old('id_edit')) : route('owner.menu.store') }}">
        @csrf
        <input type="hidden" name="_method" id="inputMethod" value="{{ $sedangEdit ? 'PUT' : 'POST' }}">
        <input type="hidden" name="id_edit" id="inputIdEdit" value="{{ old('id_edit') }}">

        <div class="field">
          <label for="inputNama">Nama menu</label>
          <input type="text" name="nama_menu" id="inputNama" class="input" maxlength="100" required
            value="{{ old('nama_menu') }}" placeholder="contoh: Kopi Saga">
        </div>
        <div class="field">
          <label for="inputKategori">Kategori</label>
          <select name="id_kategori" id="inputKategori" class="input">
            @foreach ($daftarKategori as $kategori)
              <option value="{{ $kategori->id_kategori }}" @selected(old('id_kategori') == $kategori->id_kategori)>{{ $kategori->nama_kategori }}</option>
            @endforeach
            <!-- Pilihan khusus: owner bisa menambah kategori baru dari sini -->
            <option value="baru" @selected(old('id_kategori') === 'baru')>+ Tambah kategori baru</option>
          </select>
        </div>
        <!-- Kolom nama kategori baru, hanya muncul kalau memilih "+ Tambah kategori baru" -->
        <div class="field" id="fieldKategoriBaru" @if (old('id_kategori') !== 'baru') hidden @endif>
          <label for="inputKategoriBaru">Nama kategori baru</label>
          <input type="text" name="kategori_baru" id="inputKategoriBaru" class="input" maxlength="100"
            value="{{ old('kategori_baru') }}" placeholder="contoh: Makanan">
        </div>
        <div class="dua-isian">
          <div class="field">
            <label for="inputDasar">Harga dasar (Rp)</label>
            <input type="number" name="harga_dasar" id="inputDasar" class="input" min="0" step="1" required
              value="{{ old('harga_dasar') }}" placeholder="contoh: 15000">
          </div>
          <div class="field">
            <label for="inputJual">Harga jual (Rp)</label>
            <input type="number" name="harga_jual" id="inputJual" class="input" min="0" step="1" required
              value="{{ old('harga_jual') }}" placeholder="contoh: 25000">
          </div>
        </div>
        <div class="field">
          <label for="inputStatus">Status</label>
          <select name="status" id="inputStatus" class="input">
            <option value="tersedia" @selected(old('status', 'tersedia') === 'tersedia')>Tersedia</option>
            <option value="habis" @selected(old('status') === 'habis')>Habis</option>
          </select>
        </div>

        <div class="tombol">
          <button type="button" class="btn btn-lembut" id="btnBatalForm">Batal</button>
          <button type="submit" class="btn btn-utama">Simpan</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ===== Pop up konfirmasi hapus ===== -->
  <div class="overlay" id="popupHapus" role="dialog" aria-modal="true" aria-labelledby="judulHapus">
    <div class="modal">
      <h3 id="judulHapus">Hapus menu?</h3>
      <p>Menu <b id="namaHapus"></b> akan dihapus dari daftar.</p>
      <div class="tombol">
        <button type="button" class="btn btn-lembut" id="btnBatalHapus">Batal</button>
        <form method="POST" id="formHapus" action="">
          @csrf
          @method('DELETE')
          <button type="submit" class="btn btn-merah">Ya, hapus</button>
        </form>
      </div>
    </div>
  </div>
@endsection

@section('script')
  <script>
    const popupForm   = document.getElementById("popupForm");
    const popupHapus  = document.getElementById("popupHapus");
    const formMenu    = document.getElementById("formMenu");
    const judulForm   = document.getElementById("judulForm");
    const inputMethod = document.getElementById("inputMethod");
    const inputIdEdit = document.getElementById("inputIdEdit");

    const inputKategori     = document.getElementById("inputKategori");
    const fieldKategoriBaru = document.getElementById("fieldKategoriBaru");
    const inputKategoriBaru = document.getElementById("inputKategoriBaru");

    // Tampilkan kolom "Nama kategori baru" hanya kalau pilihan "+ Tambah kategori baru" dipilih
    function aturKategoriBaru() {
      const pilihBaru = inputKategori.value === "baru";
      fieldKategoriBaru.hidden = !pilihBaru;
      inputKategoriBaru.required = pilihBaru;
      if (!pilihBaru) inputKategoriBaru.value = "";
    }
    inputKategori.addEventListener("change", aturKategoriBaru);

    // Sembunyikan pesan error lama setiap kali formulir dibuka lagi
    function hapusPesanError() {
      const pesan = document.getElementById("pesanError");
      if (pesan) pesan.remove();
    }

    // ===== Tambah: formulir kosong, dikirim ke route store =====
    document.getElementById("btnTambah").addEventListener("click", function () {
      formMenu.reset();
      formMenu.action   = "{{ route('owner.menu.store') }}";
      inputMethod.value = "POST";
      inputIdEdit.value = "";
      formMenu.nama_menu.value   = "";
      formMenu.harga_dasar.value = "";
      formMenu.harga_jual.value  = "";
      formMenu.id_kategori.selectedIndex = 0;
      formMenu.status.value      = "tersedia";
      aturKategoriBaru();
      judulForm.textContent = "Tambah menu";
      hapusPesanError();
      popupForm.classList.add("tampil");
    });

    // ===== Edit: formulir diisi data menu yang dipilih, dikirim ke route update =====
    document.querySelectorAll(".btn-edit").forEach(function (tombol) {
      tombol.addEventListener("click", function () {
        const d = tombol.dataset;
        formMenu.action   = d.url;
        inputMethod.value = "PUT";
        inputIdEdit.value = d.id;
        formMenu.nama_menu.value   = d.nama;
        formMenu.id_kategori.value = d.kategori;
        formMenu.harga_dasar.value = d.dasar;
        formMenu.harga_jual.value  = d.jual;
        formMenu.status.value      = d.status;
        aturKategoriBaru();
        judulForm.textContent = "Edit menu";
        hapusPesanError();
        popupForm.classList.add("tampil");
      });
    });

    document.getElementById("btnBatalForm").addEventListener("click", function () {
      popupForm.classList.remove("tampil");
    });

    // ===== Hapus: tampilkan konfirmasi, lalu kirim ke route destroy =====
    document.querySelectorAll(".btn-hapus").forEach(function (tombol) {
      tombol.addEventListener("click", function () {
        document.getElementById("formHapus").action = tombol.dataset.url;
        document.getElementById("namaHapus").textContent = tombol.dataset.nama;
        popupHapus.classList.add("tampil");
      });
    });

    document.getElementById("btnBatalHapus").addEventListener("click", function () {
      popupHapus.classList.remove("tampil");
    });

    // Saat halaman dibuka (termasuk setelah ada error), sesuaikan kolom kategori baru
    inputKategoriBaru.required = inputKategori.value === "baru";

    // Notifikasi hijau hilang sendiri setelah 3 detik
    const notif = document.getElementById("notif");
    if (notif) {
      setTimeout(function () { notif.classList.remove("tampil"); }, 3000);
    }
  </script>
@endsection