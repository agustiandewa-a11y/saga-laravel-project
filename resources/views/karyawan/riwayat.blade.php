@extends('layouts.karyawan')

@section('judul', 'Riwayat Transaksi')

@section('isi')
      <div class="atas">
        <div>
          <h1 class="judul-halaman">Riwayat Transaksi</h1>
          <p class="tanggal">Transaksi hari ini, {{ now()->locale('id')->translatedFormat('l, j F Y') }}. Cocokkan dengan uang di laci saat tutup toko.</p>
        </div>
      </div>

      <!-- ===== Ringkasan hari ini ===== -->
      <div class="ringkas-kasir">
        <div class="kotak-ringkas">
          <span>Transaksi</span>
          <b>{{ $ringkasan['jumlahSemua'] }}</b>
        </div>
        <div class="kotak-ringkas">
          <span>Total</span>
          <b>Rp{{ number_format($ringkasan['nilaiSemua'], 0, ',', '.') }}</b>
        </div>
        <div class="kotak-ringkas">
          <span>Tunai ({{ $ringkasan['jumlahTunai'] }} transaksi)</span>
          <b>Rp{{ number_format($ringkasan['nilaiTunai'], 0, ',', '.') }}</b>
        </div>
        <div class="kotak-ringkas">
          <span>QRIS ({{ $ringkasan['jumlahQris'] }} transaksi)</span>
          <b>Rp{{ number_format($ringkasan['nilaiQris'], 0, ',', '.') }}</b>
        </div>
      </div>

      <!-- Angka yang dicocokkan dengan uang fisik di laci -->
      <div class="uang-laci">
        <i class="bi bi-cash-stack"></i>
        <span>Uang tunai yang seharusnya ada di laci:
          <b>Rp{{ number_format($ringkasan['nilaiTunai'], 0, ',', '.') }}</b>
        </span>
      </div>

      <!-- ===== Tabel transaksi hari ini ===== -->
      <section class="panel">
        <table class="tabel tabel-transaksi">
          <thead>
            <tr>
              <th>Jam</th>
              <th>No. pesanan</th>
              <th>Meja</th>
              <th>Atas nama</th>
              <th>Pesanan</th>
              <th>Metode</th>
              <th>Total</th>
              <th>Dibayar</th>
              <th>Kembalian</th>
              <th>Kasir</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($daftarTransaksi as $bayar)
              <tr>
                <td>{{ $bayar->waktu_bayar->format('H:i') }}</td>
                <td><b>#{{ $bayar->pesanan->id_pesanan }}</b></td>
                <td>{{ $bayar->pesanan->meja->nomor_meja }}</td>
                <td>{{ $bayar->pesanan->nama_pelanggan ?: '-' }}</td>
                <td>
                  <ul class="rincian-pesanan">
                    @foreach ($bayar->pesanan->detail as $item)
                      <li>
                        <span class="rincian-nama">{{ $item->jumlah }}x {{ $item->menu->nama_menu ?? 'Menu sudah dihapus' }}</span>
                        <span class="rincian-harga">Rp{{ number_format($item->jumlah * $item->harga_jual, 0, ',', '.') }}</span>
                      </li>
                    @endforeach
                  </ul>
                </td>
                <td><span class="metode {{ $bayar->metode === 'QRIS' ? 'qris' : 'tunai' }}">{{ $bayar->metode === 'QRIS' ? 'QRIS' : 'Tunai' }}</span></td>
                <td><b>Rp{{ number_format($bayar->pesanan->total, 0, ',', '.') }}</b></td>
                <td>Rp{{ number_format($bayar->nominal, 0, ',', '.') }}</td>
                <td>Rp{{ number_format($bayar->kembalian, 0, ',', '.') }}</td>
                <td>{{ $bayar->kasir->nama ?? '-' }}</td>
              </tr>
            @empty
              <tr>
                <td colspan="10" class="kosong">Belum ada transaksi hari ini.</td>
              </tr>
            @endforelse
          </tbody>
        </table>

        @include('partials.halaman', ['data' => $daftarTransaksi, 'satuan' => 'transaksi'])
      </section>
@endsection