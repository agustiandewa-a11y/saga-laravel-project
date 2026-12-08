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
                  <!-- Bahan yang sudah habis tidak bisa dipilih -->
                  <option value="{{ $stok->id_stok }}" data-satuan="{{ $stok->satuan }}"
                    @selected(old('id_stok') == $stok->id_stok)
                    @disabled((float) $stok->jumlah <= 0)>
                    {{ $stok->nama_bahan }}
                    @if ((float) $stok->jumlah <= 0)
                      (habis)
                    @else
                      (sisa {{ \App\Models\Stok::angka($stok->jumlah) }} {{ $stok->satuan }})
                    @endif
                  </option>
                @endforeach
              </select>
            </div>

            <div class="field">
              <label for="inputJumlah">Jumlah keluar <span id="teksSatuan"></span></label>
              <input type="number" name="jumlah" id="inputJumlah" class="input" min="0" step="any" required
                value="{{ old('jumlah') }}" placeholder="contoh: 1">
            </div>

            <div class="field">
              <label for="inputPilihanKeterangan">Keterangan</label>
              <select name="pilihan_keterangan" id="inputPilihanKeterangan" class="input" required>
                <option value="">Pilih keterangan</option>
                @foreach ($pilihanKeterangan as $pilihan)
                  <option value="{{ $pilihan }}" @selected(old('pilihan_keterangan') === $pilihan)>{{ $pilihan }}</option>
                @endforeach
              </select>
            </div>

            <!-- Kotak isi sendiri: hanya muncul kalau memilih "Lainnya" -->
            <div class="field" id="fieldKeteranganLain" @if (old('pilihan_keterangan') !== 'Lainnya') hidden @endif>
              <label for="inputKeteranganLain">Tulis keterangan</label>
              <input type="text" name="keterangan_lain" id="inputKeteranganLain" class="input" maxlength="200"
                value="{{ old('keterangan_lain') }}" placeholder="contoh: dipinjam untuk acara">
            </div>

            <p class="bantuan">Catat stok keluar saat satu kemasan sudah habis dipakai, atau saat bahan rusak dan terbuang. Tanggal dan jam dicatat otomatis.</p>

            <button type="submit" class="btn btn-utama">Simpan stok keluar</button>
          </form>
        </section>

        <!-- ===== Kanan: bahan yang perlu dilaporkan ke owner ===== -->
        <section class="panel">
          <div class="judul-panel"><h3>Stok perlu dilaporkan</h3></div>
          <p class="bantuan">Bahan di bawah ini menipis atau habis. Kabari owner supaya segera dibeli.</p>
          <table class="tabel">
            <thead>
              <tr>
                <th>Bahan</th>
                <th>Sisa</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($stokPerluLapor as $stok)
                <tr>
                  <td><b>{{ $stok->nama_bahan }}</b></td>
                  <td>{{ \App\Models\Stok::angka($stok->jumlah) }} {{ $stok->satuan }}</td>
                  <td>
                    @if ((float) $stok->jumlah <= 0)
                      <span class="status habis">Habis</span>
                    @else
                      <span class="status menipis">Menipis</span>
                    @endif
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="3" class="kosong">Semua stok masih aman.</td>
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
    // Tampilkan satuan bahan yang dipilih di samping label jumlah, contoh: "Jumlah keluar (kaleng)"
    const inputBahan = document.getElementById("inputBahan");
    const teksSatuan = document.getElementById("teksSatuan");

    function tampilkanSatuan() {
      const pilihan = inputBahan.options[inputBahan.selectedIndex];
      teksSatuan.textContent = pilihan.dataset.satuan ? "(" + pilihan.dataset.satuan + ")" : "";
    }

    inputBahan.addEventListener("change", tampilkanSatuan);
    tampilkanSatuan();

    // Kotak "Tulis keterangan" muncul hanya kalau memilih "Lainnya"
    const inputPilihan     = document.getElementById("inputPilihanKeterangan");
    const fieldLain        = document.getElementById("fieldKeteranganLain");
    const inputKeteranganLain = document.getElementById("inputKeteranganLain");

    function aturKeteranganLain() {
      const lainnya = inputPilihan.value === "Lainnya";
      fieldLain.hidden = !lainnya;
      inputKeteranganLain.required = lainnya;
      if (lainnya) inputKeteranganLain.focus();
    }

    inputPilihan.addEventListener("change", aturKeteranganLain);

    // Notifikasi hijau hilang sendiri setelah 4 detik
    const notif = document.getElementById("notif");
    if (notif) {
      setTimeout(function () { notif.classList.remove("tampil"); }, 4000);
    }
  </script>
@endsection