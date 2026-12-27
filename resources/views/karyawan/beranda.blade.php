@extends('layouts.karyawan')

@section('judul', 'Pesanan Masuk')

@section('isi')
      <div class="atas">
        <div>
          <h1 class="judul-halaman">Pesanan Masuk</h1>
          <p class="tanggal">Halo, {{ auth()->user()->nama }}. Halaman ini diperbarui otomatis setiap 30 detik.</p>
        </div>
        <a href="{{ route('karyawan.beranda') }}" class="btn btn-lembut btn-auto"><i class="bi bi-arrow-clockwise"></i>Muat ulang</a>
      </div>

      <!-- Pesan hasil bayar / tandai selesai / hapus / pulihkan pesanan -->
      @if (session('sukses'))
        <div class="notif tampil" id="notif">{{ session('sukses') }}</div>
      @endif
      @if (session('gagal'))
        <div class="pesan-error tampil"><i class="bi bi-exclamation-circle"></i><span>{{ session('gagal') }}</span></div>
      @endif

      <!-- ===== 1. Pesanan yang menunggu pembayaran di kasir ===== -->
      <section class="panel">
        <div class="judul-panel">
          <h3>Menunggu pembayaran</h3>
          <span class="tautan">{{ $menungguBayar->count() }} pesanan</span>
        </div>
        @include('karyawan.partials.tabel-pesanan', ['daftar' => $menungguBayar, 'jenis' => 'bayar'])
      </section>

      <!-- ===== 2. Pesanan yang sudah dibayar dan sedang dibuat ===== -->
      <section class="panel jarak-panel">
        <div class="judul-panel">
          <h3>Sedang diproses</h3>
          <span class="tautan">{{ $diproses->count() }} pesanan</span>
        </div>
        @include('karyawan.partials.tabel-pesanan', ['daftar' => $diproses, 'jenis' => 'selesai'])
      </section>

      <!-- ===== 3. Pesanan yang baru dibatalkan (hanya muncul kalau ada) ===== -->
      @if ($baruDibatalkan->isNotEmpty())
        <section class="panel jarak-panel">
          <div class="judul-panel">
            <h3>Baru dibatalkan</h3>
            <span class="tautan">{{ $baruDibatalkan->count() }} pesanan</span>
          </div>
          <p class="bantuan">Kalau pelanggannya ternyata datang, klik Pulihkan. Pesanan di sini hilang setelah 1 jam.</p>
          <table class="tabel">
            <thead>
              <tr>
                <th>No. pesanan</th>
                <th>Meja</th>
                <th>Atas nama</th>
                <th>Dibatalkan</th>
                <th>Menu</th>
                <th>Total</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($baruDibatalkan as $pesanan)
                <tr>
                  <td><b>#{{ $pesanan->id_pesanan }}</b></td>
                  <td>{{ $pesanan->meja->nomor_meja }}</td>
                  <td>{{ $pesanan->nama_pelanggan ?: '-' }}</td>
                  <td>{{ $pesanan->updated_at->format('H:i') }}</td>
                  <td>
                    @foreach ($pesanan->detail as $detail)
                      <div class="item-pesanan">{{ $detail->jumlah }}x {{ $detail->nama_menu }}</div>
                    @endforeach
                  </td>
                  <td>Rp{{ number_format($pesanan->total, 0, ',', '.') }}</td>
                  <td>
                    <form method="POST" action="{{ route('karyawan.pesanan.pulihkan', $pesanan) }}">
                      @csrf
                      <button type="submit" class="btn-kecil"><i class="bi bi-arrow-counterclockwise"></i>Pulihkan</button>
                    </form>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </section>
      @endif
@endsection

@section('popup')
  <!-- ===== Pop up konfirmasi tandai selesai ===== -->
  <div class="overlay" id="popupSelesai" role="dialog" aria-modal="true" aria-labelledby="judulSelesai">
    <div class="modal">
      <h3 id="judulSelesai">Tandai selesai?</h3>
      <p>Pesanan <b id="nomorSelesai"></b> sudah dibuat dan diantar ke meja.</p>
      <div class="tombol">
        <button type="button" class="btn btn-lembut" id="btnBatalSelesai">Batal</button>
        <form method="POST" id="formSelesai" action="">
          @csrf
          <button type="submit" class="btn btn-utama">Ya, selesai</button>
        </form>
      </div>
    </div>
  </div>

  <!-- ===== Pop up konfirmasi hapus pesanan yang belum dibayar ===== -->
  <div class="overlay" id="popupHapusPesanan" role="dialog" aria-modal="true" aria-labelledby="judulHapusPesanan">
    <div class="modal">
      <h3 id="judulHapusPesanan">Hapus pesanan?</h3>
      <p>Pesanan <b id="nomorHapusPesanan"></b> atas nama <b id="namaHapusPesanan"></b> belum dibayar dan akan dibatalkan. Kalau salah hapus, pesanan masih bisa dipulihkan selama 1 jam.</p>
      <div class="tombol">
        <button type="button" class="btn btn-lembut" id="btnBatalHapusPesanan">Batal</button>
        <form method="POST" id="formHapusPesanan" action="">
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
    const popupSelesai = document.getElementById("popupSelesai");

    // Tombol "Tandai selesai": isi alamat formulir lalu buka pop up
    document.querySelectorAll(".btn-selesai").forEach(function (tombol) {
      tombol.addEventListener("click", function () {
        document.getElementById("formSelesai").action = tombol.dataset.url;
        document.getElementById("nomorSelesai").textContent = "#" + tombol.dataset.nomor;
        popupSelesai.classList.add("tampil");
      });
    });

    document.getElementById("btnBatalSelesai").addEventListener("click", function () {
      popupSelesai.classList.remove("tampil");
    });

    // Tombol "Hapus" pada pesanan yang belum dibayar: isi alamat formulir lalu buka pop up
    const popupHapusPesanan = document.getElementById("popupHapusPesanan");
    document.querySelectorAll(".btn-hapus-pesanan").forEach(function (tombol) {
      tombol.addEventListener("click", function () {
        document.getElementById("formHapusPesanan").action = tombol.dataset.url;
        document.getElementById("nomorHapusPesanan").textContent = "#" + tombol.dataset.nomor;
        document.getElementById("namaHapusPesanan").textContent = tombol.dataset.nama;
        popupHapusPesanan.classList.add("tampil");
      });
    });

    document.getElementById("btnBatalHapusPesanan").addEventListener("click", function () {
      popupHapusPesanan.classList.remove("tampil");
    });

    // Muat ulang halaman setiap 30 detik supaya pesanan baru langsung terlihat,
    // kecuali saat ada pop up yang sedang terbuka
    setInterval(function () {
      if (!document.querySelector(".overlay.tampil")) {
        window.location.reload();
      }
    }, 30000);

    const notif = document.getElementById("notif");
    if (notif) {
      setTimeout(function () { notif.classList.remove("tampil"); }, 4000);
    }
  </script>
@endsection