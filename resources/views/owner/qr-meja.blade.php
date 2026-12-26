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

      <!-- Pesan hasil tambah / hapus meja -->
      @if (session('sukses'))
        <div class="notif tampil" id="notif">{{ session('sukses') }}</div>
      @endif
      @if (session('gagal'))
        <div class="pesan-error tampil"><i class="bi bi-exclamation-circle"></i><span>{{ session('gagal') }}</span></div>
      @endif

      <!-- ===== Kartu QR setiap meja ===== -->
      <div class="grid-qr">
        @forelse ($daftarMeja as $meja)
          <!-- id="meja-9" dipakai supaya halaman bisa langsung bergulir ke meja yang baru ditambah -->
          <div class="kartu-qr {{ session('meja_baru') == $meja->id_meja ? 'baru' : '' }}" id="meja-{{ $meja->nomor_meja }}">
            <b class="merek-qr">Cafe Saga</b>
            <div class="gambar-qr" data-kode="{{ $meja->kode_qr }}"></div>
            <b class="nomor-qr">Meja {{ $meja->nomor_meja }}</b>
            <span>Scan untuk lihat menu dan pesan</span>
            <!-- layar-saja = tombol tidak ikut tercetak -->
            <button type="button" class="btn-kecil hapus btn-hapus-meja layar-saja"
              data-url="{{ route('owner.qr.hapus', $meja) }}"
              data-nomor="{{ $meja->nomor_meja }}"><i class="bi bi-trash"></i>Hapus</button>
          </div>
        @empty
          <p class="kosong">Belum ada data meja.</p>
        @endforelse
      </div>

      <!-- Tombol pindah halaman, hanya muncul kalau meja lebih dari 10 (diisi lewat script di bawah) -->
      <div class="halaman-tabel layar-saja" id="halamanQr" hidden>
        <span id="infoHalaman"></span>
        <div class="tombol-halaman" id="tombolHalaman"></div>
      </div>

      <!-- media="screen": kartu di halaman lain hanya disembunyikan di layar, jadi Cetak QR tetap mencetak semua meja -->
      <style media="screen">
        .kartu-qr.beda-halaman { display: none; }
        #halamanQr { margin-top: 20px; }
        #halamanQr[hidden] { display: none; }
      </style>
@endsection

@section('popup')
  <!-- ===== Pop up konfirmasi tambah meja ===== -->
  <div class="overlay" id="popupTambahMeja" role="dialog" aria-modal="true" aria-labelledby="judulTambahMeja">
    <div class="modal">
      <h3 id="judulTambahMeja">Tambah Meja {{ $nomorBerikutnya }}?</h3>
      <p>Sistem akan membuat <b>Meja {{ $nomorBerikutnya }}</b> beserta QR-nya.</p>
      <div class="tombol">
        <button type="button" class="btn btn-lembut" id="btnBatalTambah">Batal</button>
        <form method="POST" action="{{ route('owner.qr.tambah') }}">
          @csrf
          <button type="submit" class="btn btn-utama">Ya, tambah meja</button>
        </form>
      </div>
    </div>
  </div>

  <!-- ===== Pop up konfirmasi hapus meja ===== -->
  <div class="overlay" id="popupHapusMeja" role="dialog" aria-modal="true" aria-labelledby="judulHapusMeja">
    <div class="modal">
      <h3 id="judulHapusMeja">Hapus Meja <span class="nomorHapus"></span>?</h3>
      <p>QR <b>Meja <span class="nomorHapus"></span></b> tidak bisa dipakai lagi untuk memesan. Riwayat transaksi dari meja ini tetap tersimpan.</p>
      <div class="tombol">
        <button type="button" class="btn btn-lembut" id="btnBatalHapus">Batal</button>
        <form method="POST" id="formHapusMeja" action="">
          @csrf
          @method('DELETE')
          <button type="submit" class="btn btn-merah">Ya, hapus</button>
        </form>
      </div>
    </div>
  </div>
@endsection

@section('script')
  <!-- Library pembuat gambar QR (dari CDN, tanpa composer) -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
  <script>
    // Alamat web untuk isi QR, diambil dari APP_URL di file .env.
    // Untuk demo dengan HP: isi APP_URL dengan IP laptop (HP dan laptop satu jaringan).
    const alamatDasar = @json(rtrim(config('app.url'), '/'));

    // Buat gambar QR setiap meja: isinya alamat web + /meja/KODE (contoh: .../meja/MEJA-01)
    document.querySelectorAll(".gambar-qr").forEach(function (kotak) {
      new QRCode(kotak, { text: alamatDasar + "/meja/" + kotak.dataset.kode, width: 160, height: 160 });
    });

    // ================= HALAMAN KARTU QR (10 meja per halaman) =================
    const PER_HALAMAN = 10;
    const semuaKartu = Array.from(document.querySelectorAll(".kartu-qr"));
    const jumlahHalaman = Math.ceil(semuaKartu.length / PER_HALAMAN);
    let halamanSekarang = 1;

    function bukaHalaman(nomor) {
      halamanSekarang = Math.min(Math.max(nomor, 1), Math.max(jumlahHalaman, 1));
      const awal = (halamanSekarang - 1) * PER_HALAMAN;
      const akhir = Math.min(awal + PER_HALAMAN, semuaKartu.length);

      semuaKartu.forEach(function (kartu, urutan) {
        kartu.classList.toggle("beda-halaman", urutan < awal || urutan >= akhir);
      });

      // 10 meja atau kurang: tombol halaman tidak ditampilkan
      document.getElementById("halamanQr").hidden = jumlahHalaman <= 1;
      document.getElementById("infoHalaman").textContent =
        "Menampilkan " + (awal + 1) + "-" + akhir + " dari " + semuaKartu.length + " meja";

      const wadah = document.getElementById("tombolHalaman");
      wadah.innerHTML = "";
      for (let i = 1; i <= jumlahHalaman; i++) {
        const tombol = document.createElement("button");
        tombol.type = "button";
        tombol.className = "btn-kecil" + (i === halamanSekarang ? " aktif" : "");
        tombol.textContent = i;
        tombol.setAttribute("aria-label", "Halaman " + i);
        tombol.addEventListener("click", function () {
          bukaHalaman(i);
          window.scrollTo(0, 0);
        });
        wadah.appendChild(tombol);
      }
    }

    // Setelah hapus meja: kembali ke halaman yang tadi dibuka
    let halamanAwal = 1;
    try {
      halamanAwal = Number(sessionStorage.getItem("halamanQr")) || 1;
      sessionStorage.removeItem("halamanQr");
    } catch (e) {}

    // Setelah tambah meja: alamatnya berakhiran #meja-11, jadi langsung buka halaman tempat meja itu
    const kartuTujuan = location.hash ? document.getElementById(location.hash.slice(1)) : null;
    if (semuaKartu.includes(kartuTujuan)) {
      halamanAwal = Math.floor(semuaKartu.indexOf(kartuTujuan) / PER_HALAMAN) + 1;
    }
    bukaHalaman(halamanAwal);
    if (semuaKartu.includes(kartuTujuan)) {
      kartuTujuan.scrollIntoView();
    }

    // ================= TAMBAH DAN HAPUS MEJA =================
    // Tombol Tambah meja: buka pop up konfirmasi
    const popupTambahMeja = document.getElementById("popupTambahMeja");
    document.getElementById("btnTambahMeja").addEventListener("click", function () {
      popupTambahMeja.classList.add("tampil");
    });
    document.getElementById("btnBatalTambah").addEventListener("click", function () {
      popupTambahMeja.classList.remove("tampil");
    });

    // Tombol Hapus di kartu meja: isi nomor dan alamat hapusnya, lalu buka pop up konfirmasi
    const popupHapusMeja = document.getElementById("popupHapusMeja");
    document.querySelectorAll(".btn-hapus-meja").forEach(function (tombol) {
      tombol.addEventListener("click", function () {
        document.getElementById("formHapusMeja").action = tombol.dataset.url;
        document.querySelectorAll(".nomorHapus").forEach(function (teks) {
          teks.textContent = tombol.dataset.nomor;
        });
        popupHapusMeja.classList.add("tampil");
      });
    });
    document.getElementById("formHapusMeja").addEventListener("submit", function () {
      try { sessionStorage.setItem("halamanQr", halamanSekarang); } catch (e) {}
    });
    document.getElementById("btnBatalHapus").addEventListener("click", function () {
      popupHapusMeja.classList.remove("tampil");
    });

    // Notifikasi hijau hilang sendiri setelah 3 detik
    const notif = document.getElementById("notif");
    if (notif) {
      setTimeout(function () { notif.classList.remove("tampil"); }, 3000);
    }
  </script>
@endsection