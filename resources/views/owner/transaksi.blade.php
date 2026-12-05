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
        <table class="tabel">
          <thead>
            <tr>
              <th>No. pesanan</th>
              <th>Waktu bayar</th>
              <th>Meja</th>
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
                <td>{{ $bayar->kasir->nama ?? '-' }}</td>
                <td><span class="metode {{ $bayar->metode === 'QRIS' ? 'qris' : 'tunai' }}">{{ $bayar->metode === 'QRIS' ? 'QRIS' : 'Tunai' }}</span></td>
                <td>Rp{{ number_format($bayar->pesanan->total, 0, ',', '.') }}</td>
              </tr>
            @empty
              <tr>
                <td colspan="6" class="kosong">Belum ada transaksi hari ini.</td>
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