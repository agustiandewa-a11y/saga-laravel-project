<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Struk pesanan #{{ $pesanan->id_pesanan }} - Cafe Saga</title>
  <!-- Gaya struk dipisah dari style.css, karena ukurannya kertas printer 58 mm -->
  <link rel="stylesheet" href="{{ asset('css/struk.css') }}?v={{ filemtime(public_path('css/struk.css')) }}">
</head>
<body>
  @php
    $bayar = $pesanan->pembayaran;
    $nama  = $pesanan->nama_pelanggan ?: '-';
    $rp    = fn ($angka) => 'Rp' . number_format($angka, 0, ',', '.');

    // Extra Shot tersimpan sebagai baris sendiri dengan catatan "untuk <nama menu>".
    // Di struk, baris itu ditaruh di bawah menunya supaya jelas milik siapa
    $daftarItem = [];
    foreach ($pesanan->detail as $detail) {
        $akhir = count($daftarItem) - 1;
        if ($akhir >= 0 && $detail->catatan === 'untuk ' . $daftarItem[$akhir]['menu']->nama_menu) {
            $daftarItem[$akhir]['tambahan'][] = $detail;
        } else {
            $daftarItem[] = ['menu' => $detail, 'tambahan' => []];
        }
    }

    // Catatan di database berisi pilihan dan pesan pelanggan jadi satu, contoh:
    // "Normal Sweet, Less Ice, + Extra Shot, gelas dipisah". Di struk keduanya dipisah lagi
    $semuaPilihan = collect(\App\Models\Menu::PILIHAN)->pluck('isi')->flatten()->all();

    foreach ($daftarItem as $i => $item) {
        $namaTambahan = collect($item['tambahan'])->map(fn ($baris) => '+ ' . $baris->nama_menu)->all();

        // "+ Extra Shot" dilewati, karena sudah punya baris sendiri di bawah menunya
        $bagian = collect(explode(', ', (string) $item['menu']->catatan))
            ->filter(fn ($teks) => $teks !== '' && ! in_array($teks, $namaTambahan, true));

        $daftarItem[$i]['pilihan'] = $bagian->filter(fn ($teks) => in_array($teks, $semuaPilihan, true));
        $daftarItem[$i]['catatan'] = $bagian->reject(fn ($teks) => in_array($teks, $semuaPilihan, true))->implode(', ');
    }
  @endphp

  <!-- Tombol hanya tampil di layar, tidak ikut tercetak -->
  <div class="aksi-layar">
    <button type="button" onclick="window.print()">Cetak lagi</button>
    <a href="{{ route('karyawan.beranda') }}">Kembali ke Pesanan Masuk</a>
  </div>

  <!-- ===== Lembar 1: struk kasir (bukti pembayaran, lengkap dengan harga) ===== -->
  <div class="struk potong">
    <div class="kepala"><b>CAFE SAGA</b>Struk Kasir</div>
    <div class="garis-tebal"></div>

    <div class="baris meja"><span>Meja {{ $pesanan->meja->nomor_meja }}</span><span>#{{ $pesanan->id_pesanan }}</span></div>
    <div class="nama"><small>Atas nama:</small> {{ $nama }}</div>
    <div class="kecil">{{ $bayar->waktu_bayar->format('d/m/Y, H:i') }}</div>
    <div class="kecil">Kasir: {{ $bayar->kasir->nama ?? '-' }}</div>

    <div class="garis-tebal"></div>

    <div>
      @foreach ($daftarItem as $item)
        <div class="item">
          <div class="baris"><span>{{ $item['menu']->nama_menu }}</span><span>{{ $rp($item['menu']->jumlah * $item['menu']->harga_jual) }}</span></div>
          <div class="rincian">{{ $item['menu']->jumlah }} x {{ $rp($item['menu']->harga_jual) }}</div>
          @if ($item['pilihan']->isNotEmpty())
            <div class="rincian">{{ $item['pilihan']->implode(', ') }}</div>
          @endif
          @foreach ($item['tambahan'] as $tambahan)
            <div class="baris tambahan"><span>+ {{ $tambahan->nama_menu }} ({{ $tambahan->jumlah }}x)</span><span>{{ $rp($tambahan->jumlah * $tambahan->harga_jual) }}</span></div>
          @endforeach
          @if ($item['catatan'] !== '')
            <div class="rincian catatan">Catatan: {{ $item['catatan'] }}</div>
          @endif
        </div>
      @endforeach
    </div>

    <div class="garis-tebal"></div>

    <div class="baris total"><span>TOTAL</span><span>{{ $rp($pesanan->total) }}</span></div>
    <div class="garis"></div>
    <div class="baris"><span>Bayar ({{ $bayar->metode === 'QRIS' ? 'QRIS' : 'Tunai' }})</span><span>{{ $rp($bayar->nominal) }}</span></div>
    <div class="baris"><b>Kembalian</b><b>{{ $rp($bayar->kembalian) }}</b></div>

    <div class="garis"></div>
    <div class="kepala">Terima kasih</div>
  </div>

  <!-- ===== Lembar 2: struk waiter (untuk mengantar, tanpa harga) ===== -->
  <div class="struk waiter">
    <div class="kepala">Struk Waiter</div>
    <div class="garis-tebal"></div>

    <div class="meja">MEJA {{ $pesanan->meja->nomor_meja }}</div>
    <div class="nama"><small>Atas nama:</small> {{ $nama }}</div>

    <div class="garis-tebal"></div>

    <div>
      @foreach ($daftarItem as $item)
        <div class="item">
          <div class="baris"><span>{{ $item['menu']->jumlah }}x {{ $item['menu']->nama_menu }}</span></div>
          @if ($item['pilihan']->isNotEmpty())
            <div class="rincian">{{ $item['pilihan']->implode(', ') }}</div>
          @endif
          @foreach ($item['tambahan'] as $tambahan)
            <div class="rincian"><b>+ {{ $tambahan->nama_menu }}</b></div>
          @endforeach
          @if ($item['catatan'] !== '')
            <div class="rincian catatan">Catatan: {{ $item['catatan'] }}</div>
          @endif
        </div>
      @endforeach
    </div>

    <div class="garis-tebal"></div>
    <div class="baris kecil"><span>Pesanan #{{ $pesanan->id_pesanan }}</span><span>Dipesan {{ $pesanan->waktu_pesan->format('H:i') }}</span></div>
    <div class="kecil">Kasir: {{ $bayar->kasir->nama ?? '-' }}</div>
  </div>

  <script>
    // Begitu halaman terbuka (setelah kasir klik Cetak struk), jendela cetak langsung muncul
    window.addEventListener("load", function () {
      window.print();
    });
  </script>
</body>
</html>