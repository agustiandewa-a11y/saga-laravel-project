@extends('layouts.owner')

@section('judul', 'Kelola Stok')

@section('isi')
      <div class="atas">
        <div>
          <h1 class="judul-halaman">Kelola Stok</h1>
          <p class="tanggal">Pantau bahan baku, catat stok masuk, dan lihat riwayatnya.</p>
        </div>
        <button type="button" class="btn btn-utama btn-auto" id="btnTambah"><i class="bi bi-plus-lg"></i>Tambah bahan</button>
      </div>

      <!-- Pesan hasil proses (dikirim dari controller) -->
      @if (session('sukses'))
        <div class="notif tampil" id="notif">{{ session('sukses') }}</div>
      @endif
      @if (session('gagal'))
        <div class="pesan-error tampil"><i class="bi bi-exclamation-circle"></i><span>{{ session('gagal') }}</span></div>
      @endif

      <!-- ===== Tabel 1: daftar bahan baku ===== -->
      <section class="panel">
        <div class="judul-panel"><h3>Bahan baku</h3></div>
        <table class="tabel">
          <thead>
            <tr>
              <th>No</th>
              <th>Nama bahan</th>
              <th>Stok sekarang</th>
              <th>Batas minimum</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($daftarStok as $stok)
              <tr>
                <td>{{ $daftarStok->firstItem() + $loop->index }}</td>
                <td><b>{{ $stok->nama_bahan }}</b></td>
                <td>{{ \App\Models\Stok::angka($stok->jumlah) }} {{ $stok->satuan }}</td>
                <td>{{ \App\Models\Stok::angka($stok->batas_minimum) }} {{ $stok->satuan }}</td>
                <td>
                  <!-- 3 status: Habis (stok 0), Menipis (sampai batas minimum), Aman (di atas batas) -->
                  @if ((float) $stok->jumlah <= 0)
                    <span class="status habis">Habis</span>
                  @elseif ($stok->menipis())
                    <span class="status menipis">Menipis</span>
                  @else
                    <span class="status ada">Aman</span>
                  @endif
                </td>
                <td>
                  <button type="button" class="btn-kecil btn-masuk"
                    data-url="{{ route('owner.stok.masuk', $stok) }}"
                    data-id="{{ $stok->id_stok }}"
                    data-nama="{{ $stok->nama_bahan }}"
                    data-satuan="{{ $stok->satuan }}"><i class="bi bi-box-arrow-in-down"></i>Stok masuk</button>
                  <button type="button" class="btn-kecil btn-edit"
                    data-url="{{ route('owner.stok.update', $stok) }}"
                    data-id="{{ $stok->id_stok }}"
                    data-nama="{{ $stok->nama_bahan }}"
                    data-satuan="{{ $stok->satuan }}"
                    data-minimum="{{ (int) $stok->batas_minimum }}"><i class="bi bi-pencil"></i>Edit</button>
                  <button type="button" class="btn-kecil hapus btn-hapus"
                    data-url="{{ route('owner.stok.destroy', $stok) }}"
                    data-nama="{{ $stok->nama_bahan }}"><i class="bi bi-trash"></i>Hapus</button>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="6" class="kosong">Belum ada bahan. Klik "Tambah bahan" untuk mulai.</td>
              </tr>
            @endforelse
          </tbody>
        </table>

        @include('partials.halaman', ['data' => $daftarStok, 'satuan' => 'bahan'])
      </section>

      <!-- ===== Tabel 2: riwayat stok per tanggal ===== -->
      <section class="panel jarak-panel">
        <div class="judul-panel" style="display:flex; justify-content:space-between; align-items:center;">
          <h3>Riwayat stok</h3>
          <a href="{{ route('owner.stok.rekap') }}" class="btn btn-lembut btn-auto"><i class="bi bi-calendar3"></i>Rekap Bulanan</a>
        </div>

        <!-- Filter: langsung jalan saat tanggal dipilih atau nama bahan diketik (tanpa tombol) -->
        <form method="GET" action="{{ route('owner.stok.index') }}" class="filter-riwayat" id="formFilter">
          <!-- Supaya tabel bahan baku tetap di halaman yang sama -->
          <input type="hidden" name="page" value="{{ $daftarStok->currentPage() }}">

          <div class="field">
            <label for="filterTanggal">Tanggal</label>
            <input type="date" name="tanggal" id="filterTanggal" class="input"
              max="{{ now()->toDateString() }}" value="{{ $tanggal }}">
          </div>

          <div class="field">
            <label for="filterCari">Cari bahan</label>
            <div class="kotak-cari">
              <i class="bi bi-search"></i>
              <input type="search" name="cari" id="filterCari" class="input" maxlength="100"
                value="{{ $cari }}" placeholder="contoh: matcha">
            </div>
          </div>
        </form>

        <p class="info-cari">
          Menampilkan riwayat {{ $teksTanggal }}@if ($cari !== '') untuk bahan "<b>{{ $cari }}</b>"@endif:
          {{ $daftarRiwayat->total() }} catatan.
        </p>

        <table class="tabel">
          <thead>
            <tr>
              <th>Jam</th>
              <th>Bahan</th>
              <th>Jenis</th>
              <th>Jumlah</th>
              <th>Dicatat oleh</th>
              <th>Keterangan</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($daftarRiwayat as $riwayat)
              <tr>
                <td>{{ $riwayat->tanggal->format('H.i') }}</td>
                <td><b>{{ $riwayat->stok->nama_bahan }}</b></td>
                <td>
                  @if ($riwayat->jenis === 'masuk')
                    <span class="status ada">Masuk</span>
                  @else
                    <span class="status habis">Keluar</span>
                  @endif
                </td>
                <td>{{ $riwayat->jenis === 'masuk' ? '+' : '-' }}{{ \App\Models\Stok::angka($riwayat->jumlah) }} {{ $riwayat->stok->satuan }}</td>
                <td>{{ $riwayat->user->nama }}</td>
                <td>{{ $riwayat->keterangan ?? '-' }}</td>
              </tr>
            @empty
              <tr>
                <td colspan="6" class="kosong">
                  @if ($cari !== '')
                    Tidak ada riwayat untuk bahan "{{ $cari }}" pada {{ $teksTanggal }}.
                  @else
                    Belum ada stok masuk atau keluar pada {{ $teksTanggal }}.
                  @endif
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>

        @include('partials.halaman', ['data' => $daftarRiwayat, 'satuan' => 'riwayat'])
      </section>
@endsection

@section('popup')
  @php
    $sedangEdit = old('id_edit') !== null && old('id_edit') !== '';
    $errorBahan = $errors->any();
    $errorMasuk = $errors->masuk->any();
  @endphp

  <!-- ===== Pop up tambah / edit bahan ===== -->
  <div class="overlay {{ $errorBahan ? 'tampil' : '' }}" id="popupBahan" role="dialog" aria-modal="true" aria-labelledby="judulBahan">
    <div class="modal">
      <h3 id="judulBahan">{{ $sedangEdit ? 'Edit bahan' : 'Tambah bahan' }}</h3>

      @if ($errorBahan)
        <div class="pesan-error tampil pesan-lama">
          <i class="bi bi-exclamation-circle"></i>
          <span>{{ $errors->first() }}</span>
        </div>
      @endif

      <form method="POST" id="formBahan"
        action="{{ $sedangEdit ? route('owner.stok.update', old('id_edit')) : route('owner.stok.store') }}">
        @csrf
        <input type="hidden" name="_method" id="methodBahan" value="{{ $sedangEdit ? 'PUT' : 'POST' }}">
        <input type="hidden" name="id_edit" id="idEdit" value="{{ old('id_edit') }}">

        <div class="field">
          <label for="inputNamaBahan">Nama bahan</label>
          <input type="text" name="nama_bahan" id="inputNamaBahan" class="input" maxlength="100" required
            value="{{ old('nama_bahan') }}" placeholder="contoh: Susu UHT">
        </div>
        <div class="dua-isian">
          <div class="field">
            <label for="inputSatuan">Satuan</label>
            <input type="text" name="satuan" id="inputSatuan" class="input" maxlength="20" required list="pilihanSatuan"
              value="{{ old('satuan') }}" placeholder="contoh: liter">
            <datalist id="pilihanSatuan">
              <option value="kg"><option value="gram"><option value="liter"><option value="ml">
              <option value="pcs"><option value="pack"><option value="botol"><option value="kaleng">
            </datalist>
          </div>
          <div class="field">
            <label for="inputMinimum">Batas minimum</label>
            <input type="number" name="batas_minimum" id="inputMinimum" class="input" min="0" step="1" required
              value="{{ old('batas_minimum') }}" placeholder="contoh: 5">
          </div>
        </div>
        <div class="field" id="fieldJumlahAwal" @if ($sedangEdit) hidden @endif>
          <label for="inputJumlahAwal">Jumlah awal</label>
          <input type="number" name="jumlah_awal" id="inputJumlahAwal" class="input" min="0" step="1"
            value="{{ old('jumlah_awal') }}" placeholder="kosongkan kalau belum ada stok">
          <p class="bantuan">Jumlah awal otomatis tercatat di riwayat sebagai stok masuk.</p>
        </div>
        <p class="bantuan" id="bantuanEdit" @if (! $sedangEdit) hidden @endif>Jumlah stok tidak diubah di sini. Gunakan tombol Stok masuk supaya tercatat di riwayat.</p>

        <div class="tombol">
          <button type="button" class="btn btn-lembut tutup-popup">Batal</button>
          <button type="submit" class="btn btn-utama">Simpan</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ===== Pop up catat stok masuk ===== -->
  <div class="overlay {{ $errorMasuk ? 'tampil' : '' }}" id="popupMasuk" role="dialog" aria-modal="true" aria-labelledby="judulMasuk">
    <div class="modal">
      <h3 id="judulMasuk">Stok masuk: <span id="namaMasuk">{{ old('nama_masuk') }}</span></h3>

      @if ($errorMasuk)
        <div class="pesan-error tampil pesan-lama">
          <i class="bi bi-exclamation-circle"></i>
          <span>{{ $errors->masuk->first() }}</span>
        </div>
      @endif

      <form method="POST" id="formMasuk"
        action="{{ old('id_masuk') ? route('owner.stok.masuk', old('id_masuk')) : '' }}">
        @csrf
        <input type="hidden" name="id_masuk" id="idMasuk" value="{{ old('id_masuk') }}">
        <input type="hidden" name="nama_masuk" id="inputNamaMasuk" value="{{ old('nama_masuk') }}">
        <input type="hidden" name="satuan_masuk" id="inputSatuanMasuk" value="{{ old('satuan_masuk') }}">

        <div class="dua-isian">
          <div class="field">
            <label for="inputJumlahMasuk">Jumlah (<span id="satuanMasuk">{{ old('satuan_masuk') }}</span>)</label>
            <input type="number" name="jumlah" id="inputJumlahMasuk" class="input" min="1" step="1" required
              value="{{ old('jumlah') }}" placeholder="contoh: 10">
          </div>
          <div class="field">
            <label for="inputTanggal">Tanggal</label>
            <input type="date" name="tanggal" id="inputTanggal" class="input" required
              max="{{ now()->toDateString() }}" value="{{ old('tanggal', now()->toDateString()) }}">
          </div>
        </div>
        <div class="field">
          <label for="inputKeterangan">Keterangan</label>
          <input type="text" name="keterangan" id="inputKeterangan" class="input" maxlength="255"
            value="{{ old('keterangan') }}" placeholder="contoh: belanja di toko bahan kue">
        </div>

        <div class="tombol">
          <button type="button" class="btn btn-lembut tutup-popup">Batal</button>
          <button type="submit" class="btn btn-utama">Simpan</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ===== Pop up konfirmasi hapus ===== -->
  <div class="overlay" id="popupHapus" role="dialog" aria-modal="true" aria-labelledby="judulHapus">
    <div class="modal">
      <h3 id="judulHapus">Hapus bahan?</h3>
      <p>Bahan <b id="namaHapus"></b> akan dihapus dari daftar.</p>
      <div class="tombol">
        <button type="button" class="btn btn-lembut tutup-popup">Batal</button>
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
    const popupBahan = document.getElementById("popupBahan");
    const popupMasuk = document.getElementById("popupMasuk");
    const popupHapus = document.getElementById("popupHapus");
    const formBahan  = document.getElementById("formBahan");
    const formMasuk  = document.getElementById("formMasuk");
    const hariIni    = "{{ now()->toDateString() }}";

    // Hapus pesan error lama setiap kali pop up dibuka lagi
    function hapusPesanLama() {
      document.querySelectorAll(".pesan-lama").forEach(function (p) { p.remove(); });
    }

    // ================= FILTER RIWAYAT (tanpa tombol) =================

    const formFilter    = document.getElementById("formFilter");
    const filterTanggal = document.getElementById("filterTanggal");
    const filterCari    = document.getElementById("filterCari");

    // Pilih tanggal = langsung tampilkan riwayat tanggal itu
    filterTanggal.addEventListener("change", function () {
      if (filterTanggal.value !== "") formFilter.submit();
    });

    // Ketik nama bahan = tunggu sebentar setelah berhenti mengetik, lalu langsung cari
    let jedaCari;
    filterCari.addEventListener("input", function () {
      clearTimeout(jedaCari);
      jedaCari = setTimeout(function () { formFilter.submit(); }, 600);
    });

    // Setelah halaman dimuat ulang karena pencarian, kursor kembali ke kotak cari
    @if ($cari !== '')
      filterCari.focus();
      filterCari.setSelectionRange(filterCari.value.length, filterCari.value.length);
    @endif

    // ================= BAHAN =================

    // ===== Tambah bahan =====
    document.getElementById("btnTambah").addEventListener("click", function () {
      formBahan.action = "{{ route('owner.stok.store') }}";
      document.getElementById("methodBahan").value = "POST";
      document.getElementById("idEdit").value = "";
      formBahan.nama_bahan.value    = "";
      formBahan.satuan.value        = "";
      formBahan.batas_minimum.value = "";
      formBahan.jumlah_awal.value   = "";
      document.getElementById("fieldJumlahAwal").hidden = false;
      document.getElementById("bantuanEdit").hidden = true;
      document.getElementById("judulBahan").textContent = "Tambah bahan";
      hapusPesanLama();
      popupBahan.classList.add("tampil");
    });

    // ===== Edit bahan (nama, satuan, batas minimum) =====
    document.querySelectorAll(".btn-edit").forEach(function (tombol) {
      tombol.addEventListener("click", function () {
        const d = tombol.dataset;
        formBahan.action = d.url;
        document.getElementById("methodBahan").value = "PUT";
        document.getElementById("idEdit").value = d.id;
        formBahan.nama_bahan.value    = d.nama;
        formBahan.satuan.value        = d.satuan;
        formBahan.batas_minimum.value = d.minimum;
        formBahan.jumlah_awal.value   = "";
        document.getElementById("fieldJumlahAwal").hidden = true;
        document.getElementById("bantuanEdit").hidden = false;
        document.getElementById("judulBahan").textContent = "Edit bahan";
        hapusPesanLama();
        popupBahan.classList.add("tampil");
      });
    });

    // ===== Stok masuk =====
    document.querySelectorAll(".btn-masuk").forEach(function (tombol) {
      tombol.addEventListener("click", function () {
        const d = tombol.dataset;
        formMasuk.action = d.url;
        document.getElementById("idMasuk").value = d.id;
        document.getElementById("inputNamaMasuk").value = d.nama;
        document.getElementById("inputSatuanMasuk").value = d.satuan;
        document.getElementById("namaMasuk").textContent = d.nama;
        document.getElementById("satuanMasuk").textContent = d.satuan;
        formMasuk.jumlah.value     = "";
        formMasuk.tanggal.value    = hariIni;
        formMasuk.keterangan.value = "";
        hapusPesanLama();
        popupMasuk.classList.add("tampil");
      });
    });

    // ===== Hapus bahan =====
    document.querySelectorAll(".btn-hapus").forEach(function (tombol) {
      tombol.addEventListener("click", function () {
        document.getElementById("formHapus").action = tombol.dataset.url;
        document.getElementById("namaHapus").textContent = tombol.dataset.nama;
        popupHapus.classList.add("tampil");
      });
    });

    // Semua tombol Batal menutup pop up tempatnya berada
    document.querySelectorAll(".tutup-popup").forEach(function (tombol) {
      tombol.addEventListener("click", function () {
        tombol.closest(".overlay").classList.remove("tampil");
      });
    });

    const notif = document.getElementById("notif");
    if (notif) {
      setTimeout(function () { notif.classList.remove("tampil"); }, 3000);
    }
  </script>
@endsection