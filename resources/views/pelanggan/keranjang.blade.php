@extends('layouts.pelanggan', ['langkah' => 2])

@section('judul', 'Keranjang')

@section('isi')
      <div class="plg-sapa">
        <h1>Keranjang</h1>
        <p>Cek pesananmu. Tulis pilihan ice atau hot dan permintaan lain di catatan.</p>
      </div>

      @if (session('sukses'))
        <div class="notif tampil" id="notif">{{ session('sukses') }}</div>
      @endif
      @if ($errors->any())
        <div class="pesan-error tampil"><i class="bi bi-exclamation-circle"></i><span>{{ $errors->first() }}</span></div>
      @endif

      @if (count($ringkasan['item']) === 0)
        <div class="plg-kosong">
          <p>Keranjang masih kosong.</p>
          <a href="{{ route('pelanggan.menu', session('meja.kode')) }}" class="btn btn-utama btn-auto">Lihat menu</a>
        </div>
      @else
        <form method="POST" action="{{ route('pelanggan.perbarui') }}" id="formKeranjang">
          @csrf
          <ul class="plg-daftar plg-keranjang">
            @foreach ($ringkasan['item'] as $item)
              @php $menu = $item['menu']; @endphp
              <li class="{{ $item['tersedia'] ? '' : 'habis' }}">
                <div class="plg-baris-atas">
                  <div>
                    <b>{{ $menu->nama_menu }}</b>
                    <small>Rp{{ number_format($menu->harga_jual, 0, ',', '.') }} per porsi</small>
                  </div>
                  @if ($item['tersedia'])
                    <span class="plg-harga">Rp{{ number_format($item['subtotal'], 0, ',', '.') }}</span>
                  @else
                    <span class="status habis">Habis</span>
                  @endif
                </div>

                <div class="plg-baris-bawah">
                  <!-- Tombol kurang / tambah langsung menyimpan keranjang -->
                  <div class="plg-atur">
                    <button type="button" class="plg-ubah" data-arah="-1" aria-label="Kurangi">
                      <i class="bi bi-dash-lg"></i>
                    </button>
                    <input type="number" name="jumlah[{{ $menu->id_menu }}]" value="{{ $item['jumlah'] }}"
                      min="0" max="20" class="plg-angka" aria-label="Jumlah {{ $menu->nama_menu }}" readonly>
                    <button type="button" class="plg-ubah" data-arah="1" aria-label="Tambah">
                      <i class="bi bi-plus-lg"></i>
                    </button>
                  </div>
                  <button type="button" class="plg-hapus">Hapus</button>
                </div>

                <input type="text" name="catatan[{{ $menu->id_menu }}]" value="{{ $item['catatan'] }}" maxlength="100"
                  class="input plg-catatan"
                  placeholder="{{ str_contains($menu->nama_menu, 'Ice/Hot') ? 'Tulis ice atau hot, contoh: ice, less sugar' : 'Catatan (opsional)' }}">
              </li>
            @endforeach
          </ul>

          <div class="plg-total">
            <span>Total ({{ $ringkasan['totalPorsi'] }} porsi)</span>
            <b>Rp{{ number_format($ringkasan['totalHarga'], 0, ',', '.') }}</b>
          </div>

          <!-- Nama pemesan: wajib, dicetak di struk waiter supaya pesanan tidak salah antar -->
          <div class="field plg-nama">
            <label for="inputNama">Nama pemesan</label>
            <input type="text" name="nama_pelanggan" id="inputNama" maxlength="50" autocomplete="name"
              class="input {{ $errors->has('nama_pelanggan') ? 'salah' : '' }}"
              value="{{ old('nama_pelanggan', $namaPemesan) }}" placeholder="contoh: Budi">
              <small class="plg-error-nama" id="errorNama" hidden>Tulis nama pemesan dulu.</small>
          </div>

          <button type="submit" class="btn btn-lembut plg-lebar">Simpan catatan</button>
          <!-- Tombol ini belum mengirim pesanan, hanya membuka pop up konfirmasi -->
          <button type="button" class="btn btn-utama" id="btnPesan">
            <i class="bi bi-send"></i>Pesan sekarang
          </button>
        </form>

        <a href="{{ route('pelanggan.menu', session('meja.kode')) }}" class="plg-tautan"><i class="bi bi-arrow-left"></i>Tambah menu lain</a>

        @php
          // Menu yang habis tidak bisa dipesan
          $adaYangHabis = collect($ringkasan['item'])->contains('tersedia', false);
        @endphp

        <!-- ===== Pop up konfirmasi pesanan (sesuai sequence Bayar Pesanan: rincian + info bayar di kasir) ===== -->
        <div class="overlay" id="popupPesan" role="dialog" aria-modal="true" aria-labelledby="judulPesan">
          <div class="modal plg-modal">
            <h3 id="judulPesan">Kirim pesanan?</h3>

            @if ($adaYangHabis)
              <div class="pesan-error tampil"><i class="bi bi-exclamation-circle"></i><span>Ada menu yang sedang habis. Hapus dulu dari keranjang, lalu pesan lagi.</span></div>
              <div class="tombol">
                <button type="button" class="btn btn-lembut tutup-popup">Kembali</button>
              </div>
            @else
              <p>Atas nama: <b id="namaKonfirmasi"></b></p>

              <ul class="plg-daftar">
                @foreach ($ringkasan['item'] as $item)
                  <li>
                    <div>
                      <b>{{ $item['jumlah'] }}x {{ $item['menu']->nama_menu }}</b>
                      @if ($item['catatan'] !== '')
                        <small>Catatan: {{ $item['catatan'] }}</small>
                      @endif
                    </div>
                    <span class="plg-harga">Rp{{ number_format($item['subtotal'], 0, ',', '.') }}</span>
                  </li>
                @endforeach
              </ul>

              <div class="plg-total">
                <span>Total</span>
                <b>Rp{{ number_format($ringkasan['totalHarga'], 0, ',', '.') }}</b>
              </div>
              <p>Pembayaran dilakukan di kasir, tunai atau QRIS.</p>

              <div class="tombol">
                <button type="button" class="btn btn-lembut tutup-popup">Batal</button>
                <!-- form="formKeranjang": tombol di luar formulir tetap mengirim formulir keranjang, tapi ke route pesan -->
                <button type="submit" class="btn btn-utama" form="formKeranjang" formaction="{{ route('pelanggan.pesan') }}">Ya, kirim pesanan</button>
              </div>
            @endif
          </div>
        </div>
      @endif
@endsection

@section('script')
  <script>
    const formKeranjang = document.getElementById("formKeranjang");

    if (formKeranjang) {
      // Tombol - dan +: ubah jumlah lalu langsung simpan (catatan dan nama ikut tersimpan)
      document.querySelectorAll(".plg-ubah").forEach(function (tombol) {
        tombol.addEventListener("click", function () {
          const angka = tombol.parentElement.querySelector(".plg-angka");
          const baru = Number(angka.value) + Number(tombol.dataset.arah);
          angka.value = Math.min(20, Math.max(0, baru));
          formKeranjang.submit();
        });
      });

      // Tombol Hapus: jumlah dijadikan 0 lalu disimpan
      document.querySelectorAll(".plg-hapus").forEach(function (tombol) {
        tombol.addEventListener("click", function () {
          tombol.closest("li").querySelector(".plg-angka").value = 0;
          formKeranjang.submit();
        });
      });
    }

    // Pesan sekarang: cek nama dulu, baru buka pop up konfirmasi
    const btnPesan   = document.getElementById("btnPesan");
    const popupPesan = document.getElementById("popupPesan");
    const inputNama  = document.getElementById("inputNama");
    const errorNama  = document.getElementById("errorNama");
    const namaKonfirmasi = document.getElementById("namaKonfirmasi");

    if (btnPesan && popupPesan) {
      btnPesan.addEventListener("click", function () {
        const nama = inputNama.value.trim();

        // Nama kosong: tampilkan pesan dan arahkan kursor ke kotak nama
        if (nama === "") {
          errorNama.hidden = false;
          inputNama.classList.add("salah");
          inputNama.focus();
          return;
        }

        errorNama.hidden = true;
        inputNama.classList.remove("salah");
        if (namaKonfirmasi) namaKonfirmasi.textContent = nama;
        popupPesan.classList.add("tampil");
      });

      popupPesan.querySelectorAll(".tutup-popup").forEach(function (tombol) {
        tombol.addEventListener("click", function () {
          popupPesan.classList.remove("tampil");
        });
      });
    }

    const notif = document.getElementById("notif");
    if (notif) {
      setTimeout(function () { notif.classList.remove("tampil"); }, 2500);
    }
  </script>
@endsection