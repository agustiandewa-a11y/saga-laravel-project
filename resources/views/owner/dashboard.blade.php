@extends('layouts.owner')

@section('judul', 'Dashboard Owner')

@section('isi')
      <div class="atas">
        <p class="tanggal">{{ now()->locale('id')->translatedFormat('l, j F Y') }}</p>
        <div class="profil"><span class="inisial">{{ strtoupper(substr(auth()->user()->nama, 0, 1)) }}</span>{{ auth()->user()->nama }}</div>
      </div>

      <!-- Banner sapaan (angka penjualan masih data statis, dihubungkan ke database nanti) -->
      <section class="banner">
        <div class="hiasan" aria-hidden="true"><span class="daun kiri-bawah"></span><span class="daun kanan-bawah"></span></div>
        <div>
          <h2>Halo, {{ auth()->user()->nama }}</h2>
          <p>Ini ringkasan Cafe Saga hari ini.</p>
        </div>
        <div class="angka-utama">
          <small>Total penjualan hari ini</small>
          <strong>Rp1.250.000</strong>
        </div>
      </section>

      <!-- Statistik singkat (data statis) -->
      <section class="statistik">
        <div>
          <p class="label">Jumlah pesanan</p>
          <p class="nilai">42</p>
          <p class="ket">4 menunggu pembayaran</p>
        </div>
        <div>
          <p class="label"><span class="titik" style="background:#8E7A55"></span>Pemasukan tunai</p>
          <p class="nilai">Rp530.000</p>
          <p class="ket">16 transaksi</p>
        </div>
        <div>
          <p class="label"><span class="titik" style="background:#103217"></span>Pemasukan QRIS (via Mojoo)</p>
          <p class="nilai">Rp720.000</p>
          <p class="ket">22 transaksi</p>
        </div>
      </section>

      <div class="dua-kolom">
        <!-- Status stok bahan baku (data dari database) -->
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

        <!-- Transaksi terbaru (data statis) -->
        <section class="panel">
          <div class="judul-panel">
            <h3>Transaksi terbaru</h3>
            <a href="#" class="tautan">Lihat semua</a>
          </div>
          <ul class="transaksi">
            <li><span class="meja">05</span><div class="info"><b>Rp45.000</b><span>Meja 5 &middot; 14.20</span></div><span class="metode qris">QRIS</span></li>
            <li><span class="meja">02</span><div class="info"><b>Rp28.000</b><span>Meja 2 &middot; 14.05</span></div><span class="metode tunai">Tunai</span></li>
            <li><span class="meja">08</span><div class="info"><b>Rp63.000</b><span>Meja 8 &middot; 13.48</span></div><span class="metode qris">QRIS</span></li>
            <li><span class="meja">01</span><div class="info"><b>Rp35.000</b><span>Meja 1 &middot; 13.30</span></div><span class="metode tunai">Tunai</span></li>
            <li><span class="meja">06</span><div class="info"><b>Rp52.000</b><span>Meja 6 &middot; 13.12</span></div><span class="metode qris">QRIS</span></li>
          </ul>
        </section>
      </div>
@endsection