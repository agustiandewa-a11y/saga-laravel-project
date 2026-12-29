@extends('layouts.owner')

@section('judul', 'Kelola Menu')

@section('isi')
      <div class="atas">
        <div>
          <h1 class="judul-halaman">Kelola Menu</h1>
          <p class="tanggal">Tambah, ubah, dan hapus menu, serta atur kategori Cafe Saga.</p>
        </div>
        <!-- Tombol utama berubah sesuai tab yang sedang dibuka -->
        @if ($tab === 'kategori')
          <button type="button" class="btn btn-utama btn-auto" id="btnTambahKategori"><i class="bi bi-plus-lg"></i>Tambah kategori</button>
        @else
          <button type="button" class="btn btn-utama btn-auto" id="btnTambah"><i class="bi bi-plus-lg"></i>Tambah menu</button>
        @endif
      </div>

      <!-- Pesan hasil tambah / edit / hapus (dikirim dari controller) -->
      @if (session('sukses'))
        <div class="notif tampil" id="notif">{{ session('sukses') }}</div>
      @endif
      @if (session('gagal'))
        <div class="pesan-error tampil"><i class="bi bi-exclamation-circle"></i><span>{{ session('gagal') }}</span></div>
      @endif

      <!-- ===== Tab: Daftar menu / Kategori ===== -->
      <nav class="tab-halaman" aria-label="Bagian Kelola Menu">
        <a href="{{ route('owner.menu.index') }}" class="{{ $tab === 'menu' ? 'aktif' : '' }}">Daftar menu</a>
        <a href="{{ route('owner.menu.index', ['tab' => 'kategori']) }}" class="{{ $tab === 'kategori' ? 'aktif' : '' }}">Kategori</a>
      </nav>

      @if ($tab === 'menu')
        <!-- ===== Isi tab Daftar menu ===== -->
        <section class="panel">
          <table class="tabel">
            <thead>
              <tr>
                <th>No</th>
                <th>Foto</th>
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
                  @php $urlFoto = $menu->urlFoto(); @endphp
                  <td>{{ $daftarMenu->firstItem() + $loop->index }}</td>
                  <td>
                    <!-- Foto kecil: foto unggahan owner, atau foto bawaan kalau ada -->
                    @if ($urlFoto)
                      <img src="{{ $urlFoto }}" alt="Foto {{ $menu->nama_menu }}" class="foto-menu-kecil" loading="lazy">
                    @else
                      <span class="foto-menu-kecil kosong-foto" title="Belum ada foto"><i class="bi bi-image"></i></span>
                    @endif
                  </td>
                  <td><b>{{ $menu->nama_menu }}</b></td>
                  <td>
                    {{ $menu->kategori->nama_kategori }}
                    <!-- Penanda: menu ini tidak tampil ke pelanggan karena kategorinya disembunyikan -->
                    @if ($menu->kategori->status === 'disembunyikan')
                      <span class="label-kecil">Kategori disembunyikan</span>
                    @endif
                  </td>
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
                      data-status="{{ $menu->status }}"
                      data-foto="{{ $urlFoto }}"
                      data-unggahan="{{ $menu->foto ? '1' : '0' }}"><i class="bi bi-pencil"></i>Edit</button>
                    <button type="button" class="btn-kecil hapus btn-hapus"
                      data-url="{{ route('owner.menu.destroy', $menu) }}"
                      data-nama="{{ $menu->nama_menu }}"><i class="bi bi-trash"></i>Hapus</button>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="8" class="kosong">Belum ada menu. Klik "Tambah menu" untuk mulai mengisi.</td>
                </tr>
              @endforelse
            </tbody>
          </table>

          @include('partials.halaman', ['data' => $daftarMenu, 'satuan' => 'menu'])
        </section>
      @else
        <!-- ===== Isi tab Kategori ===== -->
        <section class="panel">
          <table class="tabel">
            <thead>
              <tr>
                <th>No</th>
                <th>Nama kategori</th>
                <th>Jumlah menu</th>
                <th>Status</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($halamanKategori as $kategori)
                <tr>
                  <td>{{ $halamanKategori->firstItem() + $loop->index }}</td>
                  <td><b>{{ $kategori->nama_kategori }}</b></td>
                  <td>{{ $kategori->menu_count }} menu</td>
                  <td>
                    <span class="status {{ $kategori->status === 'ditampilkan' ? 'ada' : 'sembunyi' }}">{{ ucfirst($kategori->status) }}</span>
                  </td>
                  <td>
                    <button type="button" class="btn-kecil btn-edit-kategori"
                      data-url="{{ route('owner.kategori.update', $kategori) }}"
                      data-id="{{ $kategori->id_kategori }}"
                      data-nama="{{ $kategori->nama_kategori }}"
                      data-status="{{ $kategori->status }}"
                      data-manis="{{ $kategori->pilihan_manis ? '1' : '0' }}"
                      data-es="{{ $kategori->pilihan_es ? '1' : '0' }}"
                      data-tambahan="{{ $kategori->pilihan_tambahan ? '1' : '0' }}"
                      data-kunci="{{ $kategori->adalahTambahan() ? '1' : '0' }}"><i class="bi bi-pencil"></i>Edit</button>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="5" class="kosong">Belum ada kategori. Klik "Tambah kategori" untuk mulai.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
          @include('partials.halaman', ['data' => $halamanKategori, 'satuan' => 'kategori'])
          <p class="bantuan">Kategori yang disembunyikan beserta semua menunya tidak tampil di halaman pelanggan. Datanya tetap tersimpan.</p>
        </section>
      @endif
@endsection

@section('popup')
  @php
    // Kalau isian formulir salah, formulir dibuka lagi dengan isian sebelumnya
    $sedangEdit         = old('id_edit') !== null && old('id_edit') !== '';
    $sedangEditKategori = old('id_edit_kategori') !== null && old('id_edit_kategori') !== '';
    $errorKategori      = $errors->kategori->any();
    // Kategori Add Ons: namanya dikunci dan tidak punya pilihan pop up sendiri
    $kategoriKunci      = $sedangEditKategori
        && (bool) $daftarKategori->firstWhere('id_kategori', (int) old('id_edit_kategori'))?->adalahTambahan();
  @endphp

  <!-- ===== Pop up formulir tambah / edit menu ===== -->
  <div class="overlay {{ $errors->any() ? 'tampil' : '' }}" id="popupForm" role="dialog" aria-modal="true" aria-labelledby="judulForm">
    <div class="modal">
      <h3 id="judulForm">{{ $sedangEdit ? 'Edit menu' : 'Tambah menu' }}</h3>

      @if ($errors->any())
        <div class="pesan-error tampil pesan-lama">
          <i class="bi bi-exclamation-circle"></i>
          <span>{{ $errors->first() }}</span>
        </div>
      @endif

      <!-- enctype multipart/form-data wajib supaya file foto ikut terkirim -->
      <form method="POST" id="formMenu" enctype="multipart/form-data"
        action="{{ $sedangEdit ? route('owner.menu.update', old('id_edit')) : route('owner.menu.store') }}">
        @csrf
        <input type="hidden" name="_method" id="inputMethod" value="{{ $sedangEdit ? 'PUT' : 'POST' }}">
        <input type="hidden" name="id_edit" id="inputIdEdit" value="{{ old('id_edit') }}">

        <div class="field">
          <label for="inputNama">Nama menu</label>
          <input type="text" name="nama_menu" id="inputNama" class="input" maxlength="100" required
            value="{{ old('nama_menu') }}" placeholder="contoh: Kopi Saga">
        </div>

        <!-- Foto menu (boleh kosong). Pratinjau langsung muncul setelah file dipilih -->
        <div class="field">
          <label for="inputFoto">Foto menu</label>
          <div class="baris-foto">
            <img id="pratinjauFoto" class="pratinjau-foto" alt="Pratinjau foto menu" hidden>
            <span id="pratinjauKosong" class="pratinjau-foto kosong-foto"><i class="bi bi-image"></i></span>
            <div class="isian-foto">
              <input type="file" name="foto" id="inputFoto" class="input" accept="image/jpeg,image/png,image/webp">
              <p class="bantuan">JPG, PNG, atau WEBP, maksimal 2 MB. Kosongkan kalau tidak ingin mengganti foto.</p>
              <!-- Hanya muncul saat edit menu yang sudah punya foto unggahan -->
              <label class="cek-hapus-foto" id="labelHapusFoto" hidden>
                <input type="checkbox" name="hapus_foto" value="1" id="inputHapusFoto"> Hapus foto ini
              </label>
            </div>
          </div>
        </div>

        <div class="field">
          <label for="inputKategori">Kategori</label>
          <!-- Pilihan kategori dan tombol + untuk tambah cepat -->
          <div class="baris-kategori">
            <select name="id_kategori" id="inputKategori" class="input">
              @foreach ($daftarKategori as $kategori)
                <option value="{{ $kategori->id_kategori }}" @selected(old('id_kategori') == $kategori->id_kategori)>{{ $kategori->nama_kategori }}</option>
              @endforeach
            </select>
            <button type="button" class="btn-kecil btn-plus" id="btnKategoriCepat" aria-label="Tambah kategori baru" title="Tambah kategori baru"><i class="bi bi-plus-lg"></i></button>
          </div>

          <!-- Kotak tambah kategori cepat (muncul saat tombol + diklik) -->
          <div class="tambah-cepat" id="kotakKategoriCepat" hidden>
            <label for="inputKategoriCepat">Nama kategori baru</label>
            <div class="baris-kategori">
              <input type="text" id="inputKategoriCepat" class="input" maxlength="100" placeholder="contoh: Makanan">
              <button type="button" class="btn-kecil" id="btnSimpanKategoriCepat">Simpan</button>
            </div>
            <p class="pesan-cepat" id="pesanKategoriCepat" hidden></p>
          </div>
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
          <button type="button" class="btn btn-lembut tutup-popup">Batal</button>
          <button type="submit" class="btn btn-utama">Simpan</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ===== Pop up formulir tambah / edit kategori (dari tab Kategori) ===== -->
  <div class="overlay {{ $errorKategori ? 'tampil' : '' }}" id="popupKategori" role="dialog" aria-modal="true" aria-labelledby="judulKategori">
    <div class="modal">
      <h3 id="judulKategori">{{ $sedangEditKategori ? 'Edit kategori' : 'Tambah kategori' }}</h3>

      @if ($errorKategori)
        <div class="pesan-error tampil pesan-lama">
          <i class="bi bi-exclamation-circle"></i>
          <span>{{ $errors->kategori->first() }}</span>
        </div>
      @endif

      <form method="POST" id="formKategori"
        action="{{ $sedangEditKategori ? route('owner.kategori.update', old('id_edit_kategori')) : route('owner.kategori.store') }}">
        @csrf
        <input type="hidden" name="_method" id="methodKategori" value="{{ $sedangEditKategori ? 'PUT' : 'POST' }}">
        <input type="hidden" name="id_edit_kategori" id="idEditKategori" value="{{ old('id_edit_kategori') }}">

        <div class="field">
          <label for="inputNamaKategori">Nama kategori</label>
          <input type="text" name="nama_kategori" id="inputNamaKategori" class="input" maxlength="100" required
            value="{{ old('nama_kategori') }}" placeholder="contoh: Makanan">
          <p class="bantuan" id="infoNamaKunci" @if (! $kategoriKunci) hidden @endif>Nama kategori ini tidak bisa diganti, karena isinya dipakai sebagai tambahan di pop up pesanan.</p>
        </div>

        <!-- Pilihan yang muncul di pop up saat pelanggan memesan menu dari kategori ini -->
        <div class="field" id="fieldPilihanKategori" @if ($kategoriKunci) hidden @endif>
          <label>Pilihan saat pelanggan memesan</label>
          <label class="cek-mojoo"><input type="checkbox" name="pilihan_manis" id="cekManis" value="1" @checked(old('pilihan_manis'))>&nbsp; Tingkat kemanisan</label>
          <label class="cek-mojoo"><input type="checkbox" name="pilihan_es" id="cekEs" value="1" @checked(old('pilihan_es'))>&nbsp; Es batu</label>
          <label class="cek-mojoo"><input type="checkbox" name="pilihan_tambahan" id="cekTambahan" value="1" @checked(old('pilihan_tambahan'))>&nbsp; Tambahan (Extra Shot)</label>
          <p class="bantuan">Kosongkan semua untuk makanan atau menu tanpa pilihan. Catatan dan jumlah selalu ada.</p>
        </div>

        <!-- Status hanya muncul saat Edit kategori. Kategori baru selalu ditampilkan. -->
        <div class="field" id="fieldStatusKategori" @if (! $sedangEditKategori) hidden @endif>
          <label for="inputStatusKategori">Status</label>
          <select name="status_kategori" id="inputStatusKategori" class="input">
            <option value="ditampilkan" @selected(old('status_kategori', 'ditampilkan') === 'ditampilkan')>Ditampilkan</option>
            <option value="disembunyikan" @selected(old('status_kategori') === 'disembunyikan')>Disembunyikan</option>
          </select>
          <p class="bantuan">Kalau disembunyikan, kategori ini dan semua menunya tidak tampil di halaman pelanggan.</p>
        </div>

        <div class="tombol">
          <button type="button" class="btn btn-lembut tutup-popup">Batal</button>
          <button type="submit" class="btn btn-utama">Simpan</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ===== Pop up konfirmasi hapus menu ===== -->
  <div class="overlay" id="popupHapus" role="dialog" aria-modal="true" aria-labelledby="judulHapus">
    <div class="modal">
      <h3 id="judulHapus">Hapus menu?</h3>
      <p><b id="namaHapus"></b> akan dihapus dari daftar menu dan halaman pelanggan. Riwayat transaksi dan laporan yang memuat menu ini tetap tersimpan.</p>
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
    const popupForm     = document.getElementById("popupForm");
    const popupKategori = document.getElementById("popupKategori");
    const popupHapus    = document.getElementById("popupHapus");
    const formMenu      = document.getElementById("formMenu");
    const formKategori  = document.getElementById("formKategori");
    const inputKategori = document.getElementById("inputKategori");

    // ================= FOTO MENU =================

    const inputFoto       = document.getElementById("inputFoto");
    const pratinjauFoto   = document.getElementById("pratinjauFoto");
    const pratinjauKosong = document.getElementById("pratinjauKosong");
    const labelHapusFoto  = document.getElementById("labelHapusFoto");
    const inputHapusFoto  = document.getElementById("inputHapusFoto");
    let fotoAwal = "";   // foto menu sebelum diganti (dipakai saat edit)

    // Tampilkan foto di kotak pratinjau, atau kotak kosong kalau tidak ada foto
    function tampilkanPratinjau(alamat) {
      pratinjauFoto.hidden   = !alamat;
      pratinjauKosong.hidden = !!alamat;
      if (alamat) pratinjauFoto.src = alamat;
    }

    // Siapkan bagian foto setiap kali formulir dibuka
    function aturFoto(alamat, punyaUnggahan) {
      inputFoto.value       = "";
      inputHapusFoto.checked = false;
      labelHapusFoto.hidden = !punyaUnggahan;
      fotoAwal = alamat;
      tampilkanPratinjau(alamat);
    }

    // File dipilih: pratinjau langsung diganti (belum tersimpan sebelum klik Simpan)
    inputFoto.addEventListener("change", function () {
      const file = inputFoto.files[0];
      if (file) {
        inputHapusFoto.checked = false;
        tampilkanPratinjau(URL.createObjectURL(file));
      } else {
        tampilkanPratinjau(fotoAwal);
      }
    });

    // Centang "Hapus foto": pratinjau dikosongkan
    inputHapusFoto.addEventListener("change", function () {
      if (inputHapusFoto.checked) {
        inputFoto.value = "";
        tampilkanPratinjau("");
      } else {
        tampilkanPratinjau(fotoAwal);
      }
    });

    // Hapus pesan error lama setiap kali pop up dibuka lagi
    function hapusPesanLama() {
      document.querySelectorAll(".pesan-lama").forEach(function (p) { p.remove(); });
    }

    // ================= MENU =================

    // ===== Tambah menu: formulir kosong =====
    const btnTambah = document.getElementById("btnTambah");
    if (btnTambah) {
      btnTambah.addEventListener("click", function () {
        formMenu.reset();
        formMenu.action = "{{ route('owner.menu.store') }}";
        document.getElementById("inputMethod").value = "POST";
        document.getElementById("inputIdEdit").value = "";
        formMenu.nama_menu.value   = "";
        formMenu.harga_dasar.value = "";
        formMenu.harga_jual.value  = "";
        inputKategori.selectedIndex = 0;
        formMenu.status.value      = "tersedia";
        aturFoto("", false);
        tutupKategoriCepat();
        document.getElementById("judulForm").textContent = "Tambah menu";
        hapusPesanLama();
        popupForm.classList.add("tampil");
      });
    }

    // ===== Edit menu: formulir diisi data menu yang dipilih =====
    document.querySelectorAll(".btn-edit").forEach(function (tombol) {
      tombol.addEventListener("click", function () {
        const d = tombol.dataset;
        formMenu.action = d.url;
        document.getElementById("inputMethod").value = "PUT";
        document.getElementById("inputIdEdit").value = d.id;
        formMenu.nama_menu.value   = d.nama;
        inputKategori.value        = d.kategori;
        formMenu.harga_dasar.value = d.dasar;
        formMenu.harga_jual.value  = d.jual;
        formMenu.status.value      = d.status;
        aturFoto(d.foto, d.unggahan === "1");
        tutupKategoriCepat();
        document.getElementById("judulForm").textContent = "Edit menu";
        hapusPesanLama();
        popupForm.classList.add("tampil");
      });
    });

    // ================= TAMBAH KATEGORI CEPAT (tombol + di formulir menu) =================

    const kotakCepat  = document.getElementById("kotakKategoriCepat");
    const inputCepat  = document.getElementById("inputKategoriCepat");
    const pesanCepat  = document.getElementById("pesanKategoriCepat");

    function tutupKategoriCepat() {
      kotakCepat.hidden = true;
      inputCepat.value  = "";
      pesanCepat.hidden = true;
    }

    // Tombol + membuka / menutup kotak tambah cepat
    document.getElementById("btnKategoriCepat").addEventListener("click", function () {
      kotakCepat.hidden = !kotakCepat.hidden;
      pesanCepat.hidden = true;
      if (!kotakCepat.hidden) inputCepat.focus();
    });

    // Tombol Simpan: kirim nama kategori ke server TANPA memuat ulang halaman,
    // supaya isian formulir menu yang sudah diketik tidak hilang
    document.getElementById("btnSimpanKategoriCepat").addEventListener("click", async function () {
      const nama = inputCepat.value.trim();
      if (nama === "") {
        pesanCepat.textContent = "Tulis nama kategori dulu.";
        pesanCepat.hidden = false;
        return;
      }

      try {
        const jawaban = await fetch("{{ route('owner.kategori.store') }}", {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            "Accept": "application/json",
            "X-CSRF-TOKEN": "{{ csrf_token() }}"
          },
          body: JSON.stringify({ nama_kategori: nama })
        });
        const data = await jawaban.json();

        if (!jawaban.ok) {
          // Contoh: nama kategori sudah ada (pesan dari validasi di controller)
          const pesan = data.errors && data.errors.nama_kategori ? data.errors.nama_kategori[0] : "Kategori gagal disimpan.";
          pesanCepat.textContent = pesan;
          pesanCepat.hidden = false;
          return;
        }

        // Berhasil: tambahkan ke pilihan kategori dan langsung pilih
        const pilihan = new Option(data.nama_kategori, data.id_kategori);
        inputKategori.add(pilihan);
        inputKategori.value = data.id_kategori;
        tutupKategoriCepat();
      } catch (e) {
        pesanCepat.textContent = "Koneksi bermasalah, coba lagi.";
        pesanCepat.hidden = false;
      }
    });

    // Tekan Enter di kolom kategori baru = klik Simpan (bukan menyimpan formulir menu)
    inputCepat.addEventListener("keydown", function (e) {
      if (e.key === "Enter") {
        e.preventDefault();
        document.getElementById("btnSimpanKategoriCepat").click();
      }
    });

    // ================= KATEGORI (tab Kategori) =================

    const fieldStatusKategori = document.getElementById("fieldStatusKategori");
    const inputStatusKategori = document.getElementById("inputStatusKategori");

    // Isi tiga centang pilihan, dan kunci nama kalau kategorinya Add Ons
    function aturPilihanKategori(manis, es, tambahan, kunci) {
      document.getElementById("cekManis").checked    = manis;
      document.getElementById("cekEs").checked       = es;
      document.getElementById("cekTambahan").checked = tambahan;
      document.getElementById("inputNamaKategori").readOnly  = kunci;
      document.getElementById("infoNamaKunci").hidden        = !kunci;
      document.getElementById("fieldPilihanKategori").hidden = kunci;
    }

    // Tambah kategori: isian status disembunyikan, kategori baru otomatis ditampilkan
    const btnTambahKategori = document.getElementById("btnTambahKategori");
    if (btnTambahKategori) {
      btnTambahKategori.addEventListener("click", function () {
        formKategori.action = "{{ route('owner.kategori.store') }}";
        document.getElementById("methodKategori").value = "POST";
        document.getElementById("idEditKategori").value = "";
        document.getElementById("inputNamaKategori").value = "";
        inputStatusKategori.value  = "ditampilkan";
        fieldStatusKategori.hidden = true;
        aturPilihanKategori(false, false, false, false);
        document.getElementById("judulKategori").textContent = "Tambah kategori";
        hapusPesanLama();
        popupKategori.classList.add("tampil");
      });
    }

    // Edit kategori: nama, status, dan pilihan diisi sesuai kategori yang dipilih
    document.querySelectorAll(".btn-edit-kategori").forEach(function (tombol) {
      tombol.addEventListener("click", function () {
        formKategori.action = tombol.dataset.url;
        document.getElementById("methodKategori").value = "PUT";
        document.getElementById("idEditKategori").value = tombol.dataset.id;
        document.getElementById("inputNamaKategori").value = tombol.dataset.nama;
        inputStatusKategori.value  = tombol.dataset.status;
        fieldStatusKategori.hidden = false;
        aturPilihanKategori(tombol.dataset.manis === "1", tombol.dataset.es === "1", tombol.dataset.tambahan === "1", tombol.dataset.kunci === "1");
        document.getElementById("judulKategori").textContent = "Edit kategori";
        hapusPesanLama();
        popupKategori.classList.add("tampil");
      });
    });

    // ================= HAPUS MENU =================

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

    // Notifikasi hijau hilang sendiri setelah 3 detik
    const notif = document.getElementById("notif");
    if (notif) {
      setTimeout(function () { notif.classList.remove("tampil"); }, 3000);
    }
  </script>
@endsection