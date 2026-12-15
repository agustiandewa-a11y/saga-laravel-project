@extends('layouts.owner')

@section('judul', 'QR Meja')

@section('isi')
      <div class="atas">
        <div>
          <h1 class="judul-halaman">QR Meja</h1>
          <p class="tanggal">Cetak QR lalu tempel di setiap meja. Pelanggan memindai QR untuk membuka menu.</p>
        </div>
        <div class="tombol-atas">
          <button type="button" class="btn btn-lembut btn-auto" id="btnTambahMeja"><i class="bi bi-plus-lg"></i>Tambah meja (Meja {{ $nomorBerikutnya }})</button>
          <button type="button" class="btn btn-utama btn-auto" onclick="window.print()"><i class="bi bi-printer"></i>Cetak QR</button>
        </div>
      </div>

      <!-- Pesan hasil tambah meja -->
      @if (session('sukses'))
        <div class="notif tampil" id="notif">{{ session('sukses') }}</div>
      @endif
      @if (session('gagal'))
        <div class="pesan-error tampil"><i class="bi bi-exclamation-circle"></i><span>{{ session('gagal') }}</span></div>
      @endif

      <!-- Alamat dasar web untuk isi QR.
           Diambil dari APP_URL di .env, bukan dari alamat yang sedang dibuka di browser.
           Untuk demo dengan HP: isi APP_URL dengan IP laptop (HP dan laptop satu jaringan). -->
      <section class="panel panel-form alamat-qr">
        <div class="field">
          <label for="alamatDasar">Alamat dasar</label>
          <input type="text" id="alamatDasar" class="input" value="{{ rtrim(config('app.url'), '/') }}">
          <p class="bantuan">Diambil dari APP_URL di file .env. Untuk demo HP, isi dengan IP laptop, contoh: http://192.168.1.5/saga-laravel/public</p>
        </div>
      </section>

      <!-- ===== Kartu QR setiap meja ===== -->
      <div class="grid-qr">
        @forelse ($daftarMeja as $meja)
          <!-- id="meja-9" dipakai supaya halaman bisa langsung bergulir ke meja yang baru ditambah -->
          <div class="kartu-qr {{ session('meja_baru') == $meja->id_meja ? 'baru' : '' }}" id="meja-{{ $meja->nomor_meja }}">
            <b class="merek-qr">Cafe Saga</b>
            <div class="gambar-qr" data-kode="{{ $meja->kode_qr }}"></div>
            <b class="nomor-qr">Meja {{ $meja->nomor_meja }}</b>
            <span>Scan untuk lihat menu dan pesan</span>
          </div>
        @empty
          <p class="kosong">Belum ada data meja.</p>
        @endforelse
      </div>
@endsection

@section('popup')
  <!-- ===== Pop up konfirmasi tambah meja (meja tidak bisa dihapus, jadi perlu konfirmasi) ===== -->
  <div class="overlay" id="popupTambahMeja" role="dialog" aria-modal="true" aria-labelledby="judulTambahMeja">
    <div class="modal">
      <h3 id="judulTambahMeja">Tambah Meja {{ $nomorBerikutnya }}?</h3>
      <p>Sistem akan membuat <b>Meja {{ $nomorBerikutnya }}</b> beserta QR-nya. Meja yang sudah ditambahkan tidak bisa dihapus.</p>
      <div class="tombol">
        <button type="button" class="btn btn-lembut" id="btnBatalTambah">Batal</button>
        <form method="POST" action="{{ route('owner.qr.tambah') }}">
          @csrf
          <button type="submit" class="btn btn-utama">Ya, tambah meja</button>
        </form>
      </div>
    </div>
  </div>
@endsection

@section('script')
  <!-- Library pembuat gambar QR (dari CDN, tanpa composer) -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
  <script>
    const alamatDasar = document.getElementById("alamatDasar");

    // Buat ulang semua QR: isinya alamat dasar + /meja/KODE (contoh: .../meja/MEJA-01)
    function buatSemuaQr() {
      const dasar = alamatDasar.value.trim().replace(/\/+$/, "");
      document.querySelectorAll(".gambar-qr").forEach(function (kotak) {
        kotak.innerHTML = "";
        new QRCode(kotak, { text: dasar + "/meja/" + kotak.dataset.kode, width: 160, height: 160 });
      });
    }

    alamatDasar.addEventListener("input", buatSemuaQr);
    buatSemuaQr();

    // Tombol Tambah meja: buka pop up konfirmasi
    const popupTambahMeja = document.getElementById("popupTambahMeja");
    document.getElementById("btnTambahMeja").addEventListener("click", function () {
      popupTambahMeja.classList.add("tampil");
    });
    document.getElementById("btnBatalTambah").addEventListener("click", function () {
      popupTambahMeja.classList.remove("tampil");
    });

    // Notifikasi hijau hilang sendiri setelah 3 detik
    const notif = document.getElementById("notif");
    if (notif) {
      setTimeout(function () { notif.classList.remove("tampil"); }, 3000);
    }
  </script>
@endsection