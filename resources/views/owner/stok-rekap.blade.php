@extends('layouts.owner')

@section('judul', 'Rekap Bulanan Stok')

@section('isi')
      <style>
        @media print {
          .tidak-dicetak { display: none !important; }
        }
        .baris-detail > td { background: rgba(0, 0, 0, 0.02); }
        .tabel-detail { width: 100%; margin: 4px 0 8px; }
        .tabel-detail th, .tabel-detail td { padding: 8px 12px; font-size: 14px; }
        .btn-jenis.aktif { outline: 2px solid currentColor; outline-offset: -2px; font-weight: 600; }
      </style>

      <div class="atas">
        <div>
          <h1 class="judul-halaman">Rekap Bulanan Stok</h1>
          <p class="tanggal">Rekap stok bulan {{ $teksBulan }}.</p>
        </div>
        <div class="tidak-dicetak" style="display:flex; gap:8px;">
          <a href="{{ route('owner.stok.index') }}" class="btn btn-lembut btn-auto"><i class="bi bi-arrow-left"></i>Kembali</a>
          <button type="button" class="btn btn-utama btn-auto" onclick="window.print()"><i class="bi bi-printer"></i>Cetak</button>
        </div>
      </div>

      <!-- Pilih bulan: langsung jalan saat bulan diganti -->
      <form method="GET" action="{{ route('owner.stok.rekap') }}" class="filter-riwayat tidak-dicetak" id="formBulan">
        <div class="field">
          <label for="pilihBulan">Bulan</label>
          <input type="month" name="bulan" id="pilihBulan" class="input" max="{{ now()->format('Y-m') }}" value="{{ $bulan }}">
        </div>
      </form>

      <!-- ===== Rekap stok per bahan (satu tabel, detail tanggal muncul saat tombol Detail ditekan) ===== -->
      <section class="panel">
        <div class="judul-panel"><h3>Rekap stok per bahan</h3></div>
        <table class="tabel">
          <thead>
            <tr>
              <th>No</th>
              <th>Nama bahan</th>
              <th>Stok awal</th>
              <th>Stok masuk</th>
              <th>Stok keluar</th>
              <th>Jumlah stok</th>
              <th class="tidak-dicetak">Aksi</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($ringkasan as $b)
              <!-- Baris utama: stok awal = sisa akhir bulan sebelumnya -->
              <tr>
                <td>{{ $loop->iteration }}</td>
                <td><b>{{ $b->stok->nama_bahan }}</b></td>
                <td>{{ \App\Models\Stok::angka($b->stok_awal) }} {{ $b->stok->satuan }}</td>
                <td>{{ \App\Models\Stok::angka($b->masuk) }} {{ $b->stok->satuan }}</td>
                <td>{{ \App\Models\Stok::angka($b->keluar) }} {{ $b->stok->satuan }}</td>
                <td><b>{{ \App\Models\Stok::angka($b->stok_akhir) }} {{ $b->stok->satuan }}</b></td>
                <td class="tidak-dicetak">
                  <button type="button" class="btn-kecil btn-detail" data-target="detail-{{ $b->stok->id_stok }}">
                    <i class="bi bi-chevron-down"></i>Detail stok
                  </button>
                </td>
              </tr>

              <!-- Baris detail: tersembunyi, muncul saat tombol Detail stok bahan ini ditekan -->
              <tr class="baris-detail" id="detail-{{ $b->stok->id_stok }}" hidden>
                <td colspan="7">
                  @if ($b->riwayat->isEmpty())
                    <p class="kosong" style="margin:8px 0;">Tidak ada stok masuk atau keluar pada bulan {{ $teksBulan }}.</p>
                  @else
                    <!-- Pilihan tampilan detail: semua, hanya stok masuk, atau hanya stok keluar -->
                    <div class="pilih-jenis" style="display:flex; gap:6px; margin:8px 0;">
                      <button type="button" class="btn-kecil btn-jenis aktif" data-jenis="semua">Semua</button>
                      <button type="button" class="btn-kecil btn-jenis" data-jenis="masuk"><i class="bi bi-box-arrow-in-down"></i>Stok masuk</button>
                      <button type="button" class="btn-kecil btn-jenis" data-jenis="keluar"><i class="bi bi-box-arrow-up"></i>Stok keluar</button>
                    </div>
                    <p class="kosong pesan-jenis" style="margin:8px 0;" hidden></p>

                    <table class="tabel-detail">
                      <thead>
                        <tr>
                          <th>Tanggal</th>
                          <th>Jenis</th>
                          <th>Jumlah</th>
                          <th>Dicatat oleh</th>
                          <th>Keterangan</th>
                        </tr>
                      </thead>
                      <tbody>
                        @foreach ($b->riwayat as $riwayat)
                          <tr class="baris-riwayat" data-jenis="{{ $riwayat->jenis }}">
                            <td>{{ $riwayat->tanggal->locale('id')->translatedFormat('j F Y, H.i') }}</td>
                            <td>
                              @if ($riwayat->jenis === 'masuk')
                                <span class="status ada">Masuk</span>
                              @else
                                <span class="status habis">Keluar</span>
                              @endif
                            </td>
                            <td>{{ $riwayat->jenis === 'masuk' ? '+' : '-' }}{{ \App\Models\Stok::angka($riwayat->jumlah) }} {{ $b->stok->satuan }}</td>
                            <td>{{ $riwayat->user->nama }}</td>
                            <td>{{ $riwayat->keterangan ?? '-' }}</td>
                          </tr>
                        @endforeach
                      </tbody>
                    </table>
                  @endif
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="7" class="kosong">Belum ada data stok pada bulan {{ $teksBulan }}.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </section>

      <!-- ===== Rekap akhir ===== -->
      @if ($ringkasan->isNotEmpty())
        <section class="panel jarak-panel">
          <div class="judul-panel"><h3>Rekap akhir {{ $teksBulan }}</h3></div>
          <table class="tabel">
            <tbody>
              <tr><td>Jumlah bahan yang direkap</td><td><b>{{ $rekapAkhir['bahan'] }} bahan</b></td></tr>
              <tr><td>Jumlah catatan stok masuk</td><td><b>{{ $rekapAkhir['masuk'] }} kali</b></td></tr>
              <tr><td>Jumlah catatan stok keluar</td><td><b>{{ $rekapAkhir['keluar'] }} kali</b></td></tr>
            </tbody>
          </table>
        </section>
      @endif
@endsection

@section('script')
  <script>
    // Ganti bulan = langsung tampilkan rekap bulan itu
    const pilihBulan = document.getElementById("pilihBulan");
    pilihBulan.addEventListener("change", function () {
      if (pilihBulan.value !== "") document.getElementById("formBulan").submit();
    });

    // Tombol Detail stok: buka/tutup rincian tanggal bahan yang dipilih saja
    document.querySelectorAll(".btn-detail").forEach(function (tombol) {
      tombol.addEventListener("click", function () {
        const baris = document.getElementById(tombol.dataset.target);
        const ikon  = tombol.querySelector("i");
        baris.hidden = !baris.hidden;
        ikon.className = baris.hidden ? "bi bi-chevron-down" : "bi bi-chevron-up";
      });
    });

    // Tombol Semua / Stok masuk / Stok keluar di dalam detail: hanya memengaruhi bahan itu saja
    document.querySelectorAll(".btn-jenis").forEach(function (tombol) {
      tombol.addEventListener("click", function () {
        const detail = tombol.closest(".baris-detail");
        const jenis  = tombol.dataset.jenis;
        const tabel  = detail.querySelector(".tabel-detail");
        const pesan  = detail.querySelector(".pesan-jenis");

        // Tandai tombol yang sedang dipilih
        detail.querySelectorAll(".btn-jenis").forEach(function (t) { t.classList.remove("aktif"); });
        tombol.classList.add("aktif");

        // Tampilkan baris sesuai pilihan
        let jumlahTampil = 0;
        detail.querySelectorAll(".baris-riwayat").forEach(function (b) {
          const cocok = jenis === "semua" || b.dataset.jenis === jenis;
          b.hidden = !cocok;
          if (cocok) jumlahTampil++;
        });

        // Kalau tidak ada catatan untuk jenis itu, tampilkan pesan
        tabel.hidden  = jumlahTampil === 0;
        pesan.hidden  = jumlahTampil !== 0;
        pesan.textContent = jenis === "masuk"
          ? "Tidak ada stok masuk pada bulan ini."
          : "Tidak ada stok keluar pada bulan ini.";
      });
    });
  </script>
@endsection