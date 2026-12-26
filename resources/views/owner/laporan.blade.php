@extends('layouts.owner')

@section('judul', 'Laporan Keuangan')

@section('isi')
      @php
        $rp = fn ($angka) => 'Rp' . number_format($angka, 0, ',', '.');
        $adaData = $rekap['transaksi'] > 0;
      @endphp

      <!-- ===== Kop laporan: hanya muncul saat dicetak / disimpan PDF ===== -->
      <div class="kop-cetak">
        <img src="{{ asset('Aset/logo-saga.png') }}" alt="Logo Cafe Saga">
        <div>
          <b>Cafe Saga</b>
          <span>Laporan Keuangan Bulanan</span>
        </div>
        <div class="kop-kanan">
          <b>{{ $namaPeriode }}</b>
          <span>Dicetak {{ now()->locale('id')->translatedFormat('j F Y, H.i') }}</span>
        </div>
      </div>

      <div class="atas">
        <div>
          <h1 class="judul-halaman">Laporan Keuangan</h1>
          <p class="tanggal">Periode {{ $namaPeriode }}</p>
        </div>
        @if ($adaData)
          <!-- klikCetak: browser mencetak / menyimpan PDF bagian rincian saja (revisi dosen) -->
          <button type="button" class="btn btn-utama btn-auto" id="btnCetak" onclick="window.print()"><i class="bi bi-printer"></i>Cetak / simpan PDF</button>
        @endif
      </div>

      <!-- ===== pilihPeriode: pilih bulan, laporan langsung berubah ===== -->
      <form class="filter" method="GET" action="{{ route('owner.laporan') }}">
        <div class="field">
          <label for="pilihBulan">Bulan</label>
          <select name="periode" id="pilihBulan" class="input">
            @foreach ($pilihanBulan as $kode => $nama)
              <option value="{{ $kode }}" @selected($kode === $periode)>{{ $nama }}</option>
            @endforeach
          </select>
        </div>
      </form>

      @if (! $adaData)
        <!-- Alt [tidak ada data penjualan] pada sequence -->
        <section class="panel">
          <p class="kosong">Belum ada data penjualan pada periode tersebut.</p>
        </section>
      @else
        <!-- ===== Ringkasan (hanya di layar) ===== -->
        <section class="statistik layar-saja">
          <div>
            <p class="label">Total penjualan</p>
            <p class="nilai">{{ $rp($rekap['penjualan']) }}</p>
            <p class="ket">{{ $rekap['transaksi'] }} transaksi</p>
          </div>
          <div>
            <p class="label">Total modal</p>
            <p class="nilai">{{ $rp($rekap['modal']) }}</p>
            <p class="ket">Harga dasar x jumlah terjual</p>
          </div>
          <div class="kotak-laba">
            <p class="label">Keuntungan (laba)</p>
            <p class="nilai">{{ $rp($rekap['laba']) }}</p>
            <p class="ket">{{ $rekap['penjualan'] > 0 ? round($rekap['laba'] / $rekap['penjualan'] * 100) : 0 }}% dari penjualan</p>
          </div>
        </section>

        <!-- ===== Grafik (hanya di layar) ===== -->
        <div class="dua-kolom layar-saja">
          <!-- Grafik batang: laba 6 bulan terakhir -->
          <section class="panel">
            <div class="judul-panel"><h3>Keuntungan per bulan</h3></div>
            @php $labaTertinggi = max(1, max(array_column($labaBulanan, 'laba'))); @endphp
            <div class="grafik-bulan">
              @foreach ($labaBulanan as $bulan)
                <div class="kolom-bulan {{ $bulan['kode'] === $periode ? 'dipilih' : '' }}">
                  <div class="area-batang">
                    <span class="angka">{{ $bulan['laba'] > 0 ? number_format($bulan['laba'] / 1000, 0, ',', '.') . 'rb' : '0' }}</span>
                    <div class="batang-tegak" style="height: {{ max(2, $bulan['laba'] / $labaTertinggi * 100) }}%"></div>
                  </div>
                  <span class="nama">{{ $bulan['nama'] }}</span>
                </div>
              @endforeach
            </div>
          </section>

          <!-- Grafik lingkaran: tunai dan QRIS -->
          <section class="panel">
            <div class="judul-panel"><h3>Metode pembayaran</h3></div>
            @php $persenTunai = round($rekap['tunai'] / max(1, $rekap['tunai'] + $rekap['qris']) * 100); @endphp
            <div class="grafik-metode">
              <div class="donat" style="background: conic-gradient(var(--kuningan-tua) 0 {{ $persenTunai }}%, var(--hutan) {{ $persenTunai }}% 100%)">
                <span><b>{{ $rekap['transaksi'] }}</b>transaksi</span>
              </div>
              <ul class="keterangan">
                <li><span class="titik" style="background: var(--kuningan-tua)"></span>Tunai ({{ $persenTunai }}%)<b>{{ $rp($rekap['tunai']) }}</b></li>
                <li><span class="titik" style="background: var(--hutan)"></span>QRIS via Mojoo ({{ 100 - $persenTunai }}%)<b>{{ $rp($rekap['qris']) }}</b></li>
              </ul>
            </div>
          </section>
        </div>

        <!-- Grafik batang mendatar: menu paling menguntungkan (8 teratas) -->
        <section class="panel jarak-atas layar-saja">
          <div class="judul-panel"><h3>Menu paling menguntungkan</h3></div>
          @php $labaMenuTertinggi = max(1, $rincianMenu->max('laba')); @endphp
          <div class="grafik-menu">
            @foreach ($rincianMenu->take(8) as $menu)
              <div class="baris-menu">
                <span>{{ $menu->nama_menu }}</span>
                <div class="jalur"><div class="batang-datar" style="width: {{ max(2, $menu->laba / $labaMenuTertinggi * 100) }}%"></div></div>
                <span class="angka">{{ $rp($menu->laba) }}</span>
                <span class="ket-kecil">{{ $menu->terjual }} porsi terjual</span>
              </div>
            @endforeach
          </div>
        </section>

        <!-- ===== RINCIAN: bagian yang ikut tercetak (revisi dosen: profit dan cara bayar) ===== -->
        <section class="panel jarak-atas bagian-cetak">
          <div class="judul-panel"><h3>Rincian keuntungan</h3></div>
          <table class="tabel">
            <tbody>
              <tr><td>Total penjualan ({{ $rekap['transaksi'] }} transaksi)</td><td>{{ $rp($rekap['penjualan']) }}</td></tr>
              <tr><td>Total modal</td><td>{{ $rp($rekap['modal']) }}</td></tr>
              <tr class="baris-jumlah"><td>Keuntungan (laba)</td><td>{{ $rp($rekap['laba']) }}</td></tr>
            </tbody>
          </table>
        </section>

        <section class="panel jarak-atas bagian-cetak">
          <div class="judul-panel"><h3>Rincian cara bayar</h3></div>
          <table class="tabel">
            <thead>
              <tr><th>Metode</th><th>Jumlah transaksi</th><th>Nilai</th></tr>
            </thead>
            <tbody>
              <tr><td>Tunai</td><td>{{ $rekap['jmlTunai'] }}</td><td>{{ $rp($rekap['tunai']) }}</td></tr>
              <tr><td>QRIS (via Mojoo)</td><td>{{ $rekap['jmlQris'] }}</td><td>{{ $rp($rekap['qris']) }}</td></tr>
            </tbody>
          </table>
        </section>

        <section class="panel jarak-atas bagian-cetak">
          <div class="judul-panel"><h3>Menu paling banyak dipesan</h3></div>
          <table class="tabel">
            <thead>
              <tr><th>Peringkat</th><th>Menu</th><th>Jumlah terjual</th><th>Total penjualan</th></tr>
            </thead>
            <tbody>
              @foreach ($rincianMenu->sortByDesc('terjual')->take(5)->values() as $urutan => $menu)
                <tr>
                  <td>{{ $urutan + 1 }}</td>
                  <td><b>{{ $menu->nama_menu }}</b></td>
                  <td>{{ $menu->terjual }} porsi</td>
                  <td>{{ $rp($menu->penjualan) }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </section>

        <section class="panel jarak-atas bagian-cetak">
          <div class="judul-panel"><h3>Rincian keuntungan per menu</h3></div>
          <table class="tabel">
            <thead>
              <tr>
                <th>Menu</th>
                <th>Terjual</th>
                <th>Harga dasar</th>
                <th>Harga jual</th>
                <th>Laba per porsi</th>
                <th>Total penjualan</th>
                <th>Total laba</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($rincianMenu as $menu)
                <tr>
                  <td><b>{{ $menu->nama_menu }}</b></td>
                  <td>{{ $menu->terjual }}</td>
                  <td>{{ $rp($menu->modal / $menu->terjual) }}</td>
                  <td>{{ $rp($menu->penjualan / $menu->terjual) }}</td>
                  <td>{{ $rp($menu->laba / $menu->terjual) }}</td>
                  <td>{{ $rp($menu->penjualan) }}</td>
                  <td>{{ $rp($menu->laba) }}</td>
                </tr>
              @endforeach
              <tr class="baris-jumlah">
                <td>Total</td>
                <td>{{ $rincianMenu->sum('terjual') }}</td>
                <td colspan="3"></td>
                <td>{{ $rp($rekap['penjualan']) }}</td>
                <td>{{ $rp($rekap['laba']) }}</td>
              </tr>
            </tbody>
          </table>
        </section>

        <!-- ===== Tanda tangan owner: hanya muncul saat dicetak (revisi dosen) ===== -->
        <div class="ttd-cetak">
          <p>Pontianak, {{ now()->locale('id')->translatedFormat('j F Y') }}</p>
          <p>Pemilik Cafe Saga</p>
          <div class="ruang-ttd"></div>
          <p class="nama-ttd">{{ auth()->user()->nama }}</p>
        </div>
      @endif
@endsection

@section('script')
  <script>
    // Begitu bulan diganti, laporan langsung dimuat ulang (tanpa tombol Tampilkan)
    document.getElementById("pilihBulan").addEventListener("change", function () {
      this.form.submit();
    });
  </script>
@endsection