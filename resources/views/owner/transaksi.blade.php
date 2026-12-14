@extends('layouts.owner')

@section('judul', 'Daftar Transaksi')

@section('isi')
      <div class="atas">
        <div>
          <h1 class="judul-halaman">Daftar Transaksi</h1>
          <p class="tanggal">Transaksi hari ini, {{ now()->locale('id')->translatedFormat('l, j F Y') }}. Transaksi tanggal sebelumnya ada di Laporan Keuangan.</p>
        </div>
      </div>

      <!-- ===== Filter metode bayar (langsung berubah saat dipilih) ===== -->
      <form class="filter" method="GET" action="{{ route('owner.transaksi') }}">
        <div class="field">
          <label for="filterMetode">Metode bayar</label>
          <select name="metode" id="filterMetode" class="input">
            <option value="semua" @selected($metode === 'semua')>Semua</option>
            <option value="tunai" @selected($metode === 'tunai')>Tunai</option>
            <option value="QRIS" @selected($metode === 'QRIS')>QRIS</option>
          </select>
        </div>
      </form>

      <!-- ===== Tabel transaksi hari ini (data dari database) ===== -->
      <section class="panel">
        <table class="tabel tabel-transaksi">
          <thead>
            <tr>
              <th>No. pesanan</th>
              <th>Waktu bayar</th>
              <th>Meja</th>
              <th>Pesanan</th>
              <th>Kasir</th>
              <th>Metode</th>
              <th>Total</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($daftarTransaksi as $bayar)
              <tr>
                <td><b>#{{ $bayar->pesanan->id_pesanan }}</b></td>
                <td>{{ $bayar->waktu_bayar->format('H:i') }}</td>
                <td>{{ $bayar->pesanan->meja->nomor_meja }}</td>

                <!-- Rincian menu yang dipesan: jumlah, nama, subtotal, dan catatan -->
                <td>
                  <ul class="rincian-pesanan">
                    @foreach ($bayar->pesanan->detail as $item)
                      <li>
                        <span class="rincian-nama">{{ $item->jumlah }}x {{ $item->menu->nama_menu ?? 'Menu sudah dihapus' }}</span>
                        <span class="rincian-harga">Rp{{ number_format($item->jumlah * $item->harga_jual, 0, ',', '.') }}</span>
                        @if ($item->catatan)
                          <small class="rincian-catatan">Catatan: {{ $item->catatan }}</small>
                        @endif
                      </li>
                    @endforeach
                  </ul>
                </td>

                <td>{{ $bayar->kasir->nama ?? '-' }}</td>
                <td><span class="metode {{ $bayar->metode === 'QRIS' ? 'qris' : 'tunai' }}">{{ $bayar->metode === 'QRIS' ? 'QRIS' : 'Tunai' }}</span></td>
                <td><b>Rp{{ number_format($bayar->pesanan->total, 0, ',', '.') }}</b></td>
              </tr>
            @empty
              <tr>
                <td colspan="7" class="kosong">Belum ada transaksi hari ini.</td>
              </tr>
            @endforelse
          </tbody>
        </table>

        <!-- Jumlah transaksi dan total hari ini -->
        <div class="ringkas-tabel">
          {{ $jumlahTransaksi }} transaksi, total <b>Rp{{ number_format($totalNilai, 0, ',', '.') }}</b>
        </div>

        @include('partials.halaman', ['data' => $daftarTransaksi, 'satuan' => 'transaksi'])
      </section>
@endsection

@section('script')
  <script>
    // Begitu metode diganti, formulir filter langsung dikirim (tanpa tombol)
    document.getElementById("filterMetode").addEventListener("change", function () {
      this.form.submit();
    });
  </script>
@endsection