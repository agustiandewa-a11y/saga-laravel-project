@extends('layouts.owner')

@section('judul', 'QR Meja')

@section('isi')
      <div class="atas">
        <div>
          <h1 class="judul-halaman">QR Meja</h1>
          <p class="tanggal">Cetak QR lalu tempel di setiap meja. Pelanggan memindai QR untuk membuka menu.</p>
        </div>
        <button type="button" class="btn btn-utama btn-auto" onclick="window.print()"><i class="bi bi-printer"></i>Cetak QR</button>
      </div>

      <!-- Alamat dasar web. Untuk demo dengan HP, ganti dengan IP laptop (HP dan laptop satu WiFi) -->
      <section class="panel panel-form alamat-qr">
        <div class="field">
          <label for="alamatDasar">Alamat dasar</label>
          <input type="text" id="alamatDasar" class="input" value="{{ url('/') }}">
          <p class="bantuan">Contoh untuk demo HP: http://192.168.1.5/saga-laravel/public</p>
        </div>
      </section>

      <!-- ===== Kartu QR setiap meja ===== -->
      <div class="grid-qr">
        @forelse ($daftarMeja as $meja)
          <div class="kartu-qr">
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
  </script>
@endsection