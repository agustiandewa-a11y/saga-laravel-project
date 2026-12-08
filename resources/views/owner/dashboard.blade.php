@extends('layouts.owner')

@section('judul', 'Dashboard Owner')

@section('isi')
      @php $rp = fn ($angka) => 'Rp' . number_format($angka, 0, ',', '.'); @endphp

      <div class="atas">
        <p class="tanggal">{{ now()->locale('id')->translatedFormat('l, j F Y') }}</p>
        <div class="profil"><span class="inisial">{{ strtoupper(substr(auth()->user()->nama, 0, 1)) }}</span>{{ auth()->user()->nama }}</div>
      </div>

      <!-- ===== Banner sapaan + total penjualan hari ini (data dari database) ===== -->
      <section class="banner">
        <div class="hiasan" aria-hidden="true"><span class="daun kiri-bawah"></span><span class="daun kanan-bawah"></span></div>
        <div>
          <h2>Halo, {{ auth()->user()->nama }}</h2>
          <p>Ini ringkasan Cafe Saga hari ini.</p>
        </div>
        <div class="angka-utama">
          <small>Total penjualan hari ini</small>
          <strong>{{ $rp($ringkasan['totalPenjualan']) }}</strong>
        </div>
      </section>

      <!-- ===== Statistik hari ini (data dari database) ===== -->
      <section class="statistik">
        <div>
          <p class="label">Jumlah pesanan</p>
          <p class="nilai">{{ $ringkasan['jumlahPesanan'] }}</p>
          <p class="ket">{{ $ringkasan['menungguBayar'] }} menunggu pembayaran</p>
        </div>
        <div>
          <p class="label"><span class="titik" style="background: var(--kuningan-tua)"></span>Pemasukan tunai</p>
          <p class="nilai">{{ $rp($ringkasan['tunai']) }}</p>
          <p class="ket">{{ $ringkasan['jumlahTunai'] }} transaksi</p>
        </div>
        <div>
          <p class="label"><span class="titik" style="background: var(--hutan)"></span>Pemasukan QRIS (via Mojoo)</p>
          <p class="nilai">{{ $rp($ringkasan['qris']) }}</p>
          <p class="ket">{{ $ringkasan['jumlahQris'] }} transaksi</p>
        </div>
      </section>

      <div class="dua-kolom">
        <!-- ===== Stok bahan baku: cekBatasMinimum, yang menipis ditandai merah ===== -->
        <section class="panel">
          <div class="judul-panel">
            <h3>Stok bahan baku</h3>
            <a href="{{ route('owner.stok.index') }}" class="tautan">Kelola stok</a>
          </div>
          <ul class="stok">
            @forelse ($daftarStok as $stok)
              @php
                // Batang penuh kalau stok sudah 3 kali batas minimum
                $persen = $stok->batas_minimum > 0
                    ? min(100, $stok->jumlah / ($stok->batas_minimum * 3) * 100)
                    : 100;
              @endphp
              <li class="{{ $stok->menipis() ? 'menipis' : '' }}">
                <div class="baris-stok">
                  <b>{{ $stok->nama_bahan }}</b>
                  <span>{{ \App\Models\Stok::angka($stok->jumlah) }} {{ $stok->satuan }} &nbsp;/&nbsp; min {{ \App\Models\Stok::angka($stok->batas_minimum) }} {{ $stok->satuan }}</span>
                </div>
                <div class="batang"><i style="width: {{ round($persen) }}%"></i></div>
              </li>
            @empty
              <li>Belum ada data bahan baku.</li>
            @endforelse
          </ul>
        </section>

        <!-- ===== Transaksi terbaru hari ini (data dari database) ===== -->
        <section class="panel">
          <div class="judul-panel">
            <h3>Transaksi terbaru</h3>
            <a href="{{ route('owner.transaksi') }}" class="tautan">Lihat semua</a>
          </div>
          <ul class="transaksi">
            @forelse ($transaksiTerbaru as $bayar)
              <li>
                <span class="meja">{{ $bayar->pesanan->meja->nomor_meja }}</span>
                <div class="info">
                  <b>{{ $rp($bayar->pesanan->total) }}</b>
                  <span>Meja {{ $bayar->pesanan->meja->nomor_meja }}, {{ $bayar->waktu_bayar->format('H.i') }}</span>
                </div>
                <span class="metode {{ $bayar->metode === 'QRIS' ? 'qris' : 'tunai' }}">{{ $bayar->metode === 'QRIS' ? 'QRIS' : 'Tunai' }}</span>
              </li>
            @empty
              <li class="kosong">Belum ada transaksi hari ini.</li>
            @endforelse
          </ul>
        </section>
      </div>
@endsection