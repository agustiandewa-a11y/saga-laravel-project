@extends('layouts.karyawan')

@section('judul', 'Pembayaran pesanan #' . $pesanan->id_pesanan)

@section('isi')
      <div class="atas">
        <div>
          <h1 class="judul-halaman">Pembayaran pesanan #{{ $pesanan->id_pesanan }}</h1>
          <p class="tanggal">Meja {{ $pesanan->meja->nomor_meja }}, atas nama {{ $pesanan->nama_pelanggan ?: '-' }}, dipesan {{ $pesanan->waktu_pesan->format('d/m/Y H:i') }}</p>
        </div>
        <a href="{{ route('karyawan.beranda') }}" class="btn btn-lembut btn-auto"><i class="bi bi-arrow-left"></i>Kembali</a>
      </div>

      <div class="dua-kolom">
        <!-- ===== Kiri: rincian pesanan ===== -->
        <section class="panel">
          <div class="judul-panel"><h3>Rincian pesanan</h3></div>
          <table class="tabel">
            <thead>
              <tr>
                <th>Menu</th>
                <th>Jumlah</th>
                <th>Subtotal</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($pesanan->detail as $detail)
                <tr>
                  <td>
                    <b>{{ $detail->menu->nama_menu }}</b>
                    @if ($detail->catatan)
                      <small class="item-catatan">Catatan: {{ $detail->catatan }}</small>
                    @endif
                  </td>
                  <td>{{ $detail->jumlah }}</td>
                  <td>Rp{{ number_format($detail->harga_jual * $detail->jumlah, 0, ',', '.') }}</td>
                </tr>
              @endforeach
              <tr class="baris-jumlah">
                <td colspan="2">Total</td>
                <td>Rp{{ number_format($pesanan->total, 0, ',', '.') }}</td>
              </tr>
            </tbody>
          </table>
        </section>

        <!-- ===== Kanan: pilih metode dan konfirmasi ===== -->
        <section class="panel">
          <div class="judul-panel"><h3>Metode pembayaran</h3></div>

          @if ($errors->any())
            <div class="pesan-error tampil"><i class="bi bi-exclamation-circle"></i><span>{{ $errors->first() }}</span></div>
          @endif

          <form method="POST" action="{{ route('karyawan.bayar.simpan', $pesanan) }}" id="formBayar">
            @csrf

            <div class="pilih-metode">
              <label class="metode-opsi">
                <input type="radio" name="metode" value="tunai" @checked(old('metode', 'tunai') === 'tunai')>
                <i class="bi bi-cash"></i>Tunai
              </label>
              <label class="metode-opsi">
                <input type="radio" name="metode" value="QRIS" @checked(old('metode') === 'QRIS')>
                <i class="bi bi-qr-code"></i>QRIS
              </label>
            </div>

            <!-- Bagian tunai: isi uang yang diterima, kembalian dihitung otomatis -->
            <div id="bagianTunai">
              <div class="field">
                <label for="inputNominal">Uang diterima (Rp)</label>
                <input type="number" name="nominal" id="inputNominal" class="input" min="0" step="1"
                  value="{{ old('nominal') }}" placeholder="contoh: 50000">
              </div>
              <button type="button" class="btn-kecil" id="btnUangPas">Uang pas</button>
              <div class="plg-total kembalian">
                <span>Kembalian</span>
                <b id="teksKembalian">Rp0</b>
              </div>
            </div>

            <!-- Bagian QRIS: pembayaran dicek di aplikasi Mojoo (revisi dosen) -->
            <div id="bagianQris" hidden>
              <p class="bantuan">Minta pelanggan memindai QRIS kasir. Cek pembayaran sebesar
                <b>Rp{{ number_format($pesanan->total, 0, ',', '.') }}</b> sudah masuk di aplikasi Mojoo.</p>
              <label class="cek-mojoo">
                <input type="checkbox" name="cek_mojoo" value="1" @checked(old('cek_mojoo'))>
                Pembayaran sudah masuk di aplikasi Mojoo
              </label>
            </div>

            <button type="submit" class="btn btn-utama">Konfirmasi pembayaran</button>
          </form>
        </section>
      </div>
@endsection

@section('script')
  <script>
    const total        = {{ (int) $pesanan->total }};
    const inputNominal = document.getElementById("inputNominal");
    const teksKembalian = document.getElementById("teksKembalian");
    const bagianTunai  = document.getElementById("bagianTunai");
    const bagianQris   = document.getElementById("bagianQris");

    function rupiah(angka) {
      return "Rp" + angka.toLocaleString("id-ID");
    }

    // Kembalian dihitung langsung saat kasir mengetik (di server tetap dihitung ulang)
    function hitungKembalian() {
      const nominal = Number(inputNominal.value || 0);
      const kembalian = nominal - total;
      teksKembalian.textContent = kembalian >= 0 ? rupiah(kembalian) : "Uang kurang " + rupiah(-kembalian);
    }

    // Tampilkan bagian tunai atau QRIS sesuai pilihan
    function gantiMetode() {
      const metode = document.querySelector('input[name="metode"]:checked').value;
      bagianTunai.hidden = metode !== "tunai";
      bagianQris.hidden  = metode !== "QRIS";
    }

    document.querySelectorAll('input[name="metode"]').forEach(function (pilihan) {
      pilihan.addEventListener("change", gantiMetode);
    });
    inputNominal.addEventListener("input", hitungKembalian);

    document.getElementById("btnUangPas").addEventListener("click", function () {
      inputNominal.value = total;
      hitungKembalian();
    });

    gantiMetode();
    hitungKembalian();
  </script>
@endsection