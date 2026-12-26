@extends('layouts.pelanggan', ['langkah' => 1])

@section('judul', 'Menu')

@section('isi')
      <div class="plg-sapa">
        <h1>Mau pesan apa hari ini?</h1>
        <p>Pilih menu dan kirim pesanan, lalu bayar di kasir. Pesanan kamu akan dibuat setelah pembayaran dikonfirmasi.</p>
      </div>

      <!-- Pintasan kategori: awalnya satu baris, bisa dibuka (Lihat semua) dan ditutup lagi -->
      <div class="plg-kategori-wadah">
        <nav class="plg-kategori" id="daftarKategori" aria-label="Kategori menu">
          @foreach ($daftarMenu as $kategori => $menuKategori)
            <a href="#kat-{{ $loop->index }}">{{ $kategori }}</a>
          @endforeach
        </nav>
        <button type="button" class="plg-lihat-kategori" id="btnLihatKategori"
          aria-expanded="false" aria-controls="daftarKategori" hidden>
          <span>Lihat semua</span><i class="bi bi-chevron-down"></i>
        </button>
      </div>

      <!-- Daftar menu per kategori -->
      @forelse ($daftarMenu as $kategori => $menuKategori)
        <section class="plg-kelompok" id="kat-{{ $loop->index }}">
          <h2>{{ $kategori }}</h2>
          <ul class="plg-daftar">
            @foreach ($menuKategori as $menu)
              <li id="menu-{{ $menu->id_menu }}" class="{{ $menu->status === 'habis' ? 'habis' : '' }}">
                <!-- Foto: unggahan owner, atau foto bawaan di folder Aset kalau ada -->
                @php $urlFoto = $menu->urlFoto(); @endphp
                <div class="plg-foto">
                  @if ($urlFoto)
                    <img src="{{ $urlFoto }}" alt="{{ $menu->nama_menu }}" loading="lazy" onerror="this.remove()">
                  @endif
                </div>
                <div class="plg-info">
                  <b>{{ $menu->nama_menu }}</b>
                  <span class="plg-harga">Rp{{ number_format($menu->harga_jual, 0, ',', '.') }}</span>
                  @if (str_contains($menu->nama_menu, 'Ice/Hot'))
                  @endif
                </div>

                @if ($menu->status === 'habis')
                  <span class="status habis">Habis</span>
                @else
                  <!-- Tombol tambah: setiap klik menambah 1 porsi ke keranjang -->
                  <form method="POST" action="{{ route('pelanggan.tambah', $menu) }}">
                    @csrf
                    <button type="submit" class="plg-tambah" aria-label="Tambah {{ $menu->nama_menu }}">
                      @if (isset($keranjang[$menu->id_menu]))
                        <span class="plg-jumlah">{{ $keranjang[$menu->id_menu]['jumlah'] }}</span>
                      @endif
                      <i class="bi bi-plus-lg"></i>
                    </button>
                  </form>
                @endif
              </li>
            @endforeach
          </ul>
        </section>
      @empty
        <p class="plg-kosong">Menu belum tersedia. Silakan tanya ke kasir.</p>
      @endforelse
@endsection

@section('bawah')
  <!-- Pesan singkat setelah menambah menu -->
  @if (session('sukses') || session('gagal'))
    <div class="plg-pesan {{ session('gagal') ? 'gagal' : '' }}" id="pesanSingkat">{{ session('sukses') ?? session('gagal') }}</div>
  @endif

  <!-- Bar keranjang di bawah layar, muncul kalau keranjang sudah berisi -->
  @if ($ringkasan['totalPorsi'] > 0)
    <a href="{{ route('pelanggan.keranjang') }}" class="plg-bar">
      <span><i class="bi bi-bag"></i>{{ $ringkasan['totalPorsi'] }} porsi</span>
      <span>Lihat keranjang &middot; Rp{{ number_format($ringkasan['totalHarga'], 0, ',', '.') }}</span>
    </a>
  @endif
@endsection

@section('script')
  <script>
    // Pesan singkat hilang sendiri setelah 2,5 detik
    const pesan = document.getElementById("pesanSingkat");
    if (pesan) {
      setTimeout(function () { pesan.remove(); }, 2500);
    }

    // ===== Kategori: satu baris, bisa dibuka (turun) dan ditutup (naik) =====
    const daftarKategori = document.getElementById("daftarKategori");
    const btnLihat       = document.getElementById("btnLihatKategori");

    if (daftarKategori && btnLihat) {
      const tombolPertama = daftarKategori.querySelector("a");
      const teksTombol    = btnLihat.querySelector("span");
      const ikonTombol    = btnLihat.querySelector("i");

      function tinggiSatuBaris() {
        if (!tombolPertama) return 0;
        const atasDaftar = daftarKategori.getBoundingClientRect().top;
        const bawahBubble = tombolPertama.getBoundingClientRect().bottom;
        return Math.ceil(bawahBubble - atasDaftar) + 6;
      }

      function sedangTerbuka() {
        return btnLihat.getAttribute("aria-expanded") === "true";
      }

      // Tutup: hanya baris pertama yang terlihat
      function tutupKategori() {
        daftarKategori.style.maxHeight = tinggiSatuBaris() + "px";
        btnLihat.setAttribute("aria-expanded", "false");
        teksTombol.textContent = "Lihat semua";
        ikonTombol.className = "bi bi-chevron-down";
      }

      // Buka: semua baris terlihat
      function bukaKategori() {
        daftarKategori.style.maxHeight = daftarKategori.scrollHeight + "px";
        btnLihat.setAttribute("aria-expanded", "true");
        teksTombol.textContent = "Tutup";
        ikonTombol.className = "bi bi-chevron-up";
      }

      // Tombol "Lihat semua" hanya muncul kalau kategorinya lebih dari satu baris
      function cekPerluTombol() {
        btnLihat.hidden = daftarKategori.scrollHeight <= tinggiSatuBaris() + 4;
      }

      tutupKategori();
      cekPerluTombol();

      btnLihat.addEventListener("click", function () {
        sedangTerbuka() ? tutupKategori() : bukaKategori();
      });

      // Setelah memilih kategori, daftar otomatis tertutup lagi
      daftarKategori.querySelectorAll("a").forEach(function (tautan) {
        tautan.addEventListener("click", function () {
          if (sedangTerbuka()) tutupKategori();
        });
      });

      // Kalau layar diputar atau ukurannya berubah, hitung ulang
      window.addEventListener("resize", function () {
        sedangTerbuka() ? bukaKategori() : tutupKategori();
        cekPerluTombol();
      });
    }
  </script>
@endsection