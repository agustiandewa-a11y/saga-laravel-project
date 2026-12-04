@extends('layouts.karyawan')

@section('judul', 'Catat Stok Keluar')

@section('isi')
      <div class="atas">
        <div>
          <h1 class="judul-halaman">Catat Stok Keluar</h1>
          <p class="tanggal">Catat bahan baku yang dipakai atau rusak supaya sisa stok tetap sesuai.</p>
        </div>
      </div>

      <!-- Pesan hasil simpan -->
      @if (session('sukses'))
        <div class="notif tampil" id="notif">{{ session('sukses') }}</div>
      @endif

      <div class="dua-kolom">
        <!-- ===== Kiri: formulir stok keluar ===== -->
        <section class="panel">
          <div class="judul-panel"><h3>Formulir stok keluar</h3></div>

          @if ($errors->any())
            <div class="pesan-error tampil"><i class="bi bi-exclamation-circle"></i><span>{{ $errors->first() }}</span></div>
          @endif

          <form method="POST" action="{{ route('karyawan.stok.keluar.simpan') }}">
            @csrf

            <div class="field">
              <label for="inputBahan">Bahan</label>
              <select name="id_stok" id="inputBahan" class="input" required>
                <option value="">Pilih bahan</option>
                @foreach ($daftarStok as $stok)
                  <option value="{{ $stok->id_stok }}" data-satuan="{{ $stok->satuan }}" @selected(old('id_stok') == $stok->id_stok)>
                    {{ $stok->nama_bahan }} (sisa {{ \App\Models\Stok::angka($stok->jumlah) }} {{ $stok->satuan }})
                  </option>
                @endforeach
              </select>
            </div>

            <div class="dua-isian">
              <div class="field">
                <label for="inputJumlah">Jumlah keluar <span id="teksSatuan"></span></label>
                <input type="number" name="jumlah" id="inputJumlah" class="input" min="0" step="any" required
                  value="{{ old('jumlah') }}" placeholder="contoh: 2">
              </div>
              <div class="field">
                <label for="inputTanggal">Tanggal</label>
                <input type="date" name="tanggal" id="inputTanggal" class="input" required
                  value="{{ old('tanggal', now()->toDateString()) }}" max="{{ now()->toDateString() }}">
              </div>
            </div>

            <div class="field">
              <label for="inputKeterangan">Keterangan</label>
              <input type="text" name="keterangan" id="inputKeterangan" class="input" maxlength="255"
                value="{{ old('keterangan') }}" placeholder="contoh: dipakai untuk produksi, bahan rusak">
            </div>

            <button type="submit" class="btn btn-utama">Simpan stok keluar</button>
          </form>
        </section>

        <!-- ===== Kanan: sisa stok saat ini ===== -->
        <section class="panel">
          <div class="judul-panel"><h3>Sisa stok</h3></div>
          <table class="tabel">
            <thead>
              <tr>
                <th>Bahan</th>
                <th>Sisa</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($daftarStok as $stok)
                <tr>
                  <td><b>{{ $stok->nama_bahan }}</b></td>
                  <td>{{ \App\Models\Stok::angka($stok->jumlah) }} {{ $stok->satuan }}</td>
                  <td>
                    <span class="status {{ $stok->menipis() ? 'habis' : 'ada' }}">{{ $stok->menipis() ? 'Menipis' : 'Aman' }}</span>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="3" class="kosong">Belum ada bahan. Owner menambahkannya di Kelola Stok.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </section>
      </div>

      <!-- ===== Bawah: 10 catatan stok keluar terbaru ===== -->
      <section class="panel jarak-panel">
        <div class="judul-panel"><h3>Stok keluar terbaru</h3></div>
        <table class="tabel">
          <thead>
            <tr>
              <th>Tanggal</th>
              <th>Bahan</th>
              <th>Jumlah</th>
              <th>Dicatat oleh</th>
              <th>Keterangan</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($riwayatKeluar as $riwayat)
              <tr>
                <td>{{ $riwayat->tanggal->locale('id')->translatedFormat('j M Y, H.i') }}</td>
                <td><b>{{ $riwayat->stok->nama_bahan }}</b></td>
                <td>-{{ \App\Models\Stok::angka($riwayat->jumlah) }} {{ $riwayat->stok->satuan }}</td>
                <td>{{ $riwayat->user->nama }}</td>
                <td>{{ $riwayat->keterangan ?? '-' }}</td>
              </tr>
            @empty
              <tr>
                <td colspan="5" class="kosong">Belum ada catatan stok keluar.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </section>
@endsection

@section('script')
  <script>
    // Tampilkan satuan bahan yang dipilih di samping label jumlah, contoh: "Jumlah keluar (kg)"
    const inputBahan = document.getElementById("inputBahan");
    const teksSatuan = document.getElementById("teksSatuan");

    function tampilkanSatuan() {
      const pilihan = inputBahan.options[inputBahan.selectedIndex];
      teksSatuan.textContent = pilihan.dataset.satuan ? "(" + pilihan.dataset.satuan + ")" : "";
    }

    inputBahan.addEventListener("change", tampilkanSatuan);
    tampilkanSatuan();

    // Notifikasi hijau hilang sendiri setelah 4 detik
    const notif = document.getElementById("notif");
    if (notif) {
      setTimeout(function () { notif.classList.remove("tampil"); }, 4000);
    }
  </script>
@endsection