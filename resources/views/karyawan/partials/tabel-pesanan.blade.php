{{-- Tabel pesanan untuk halaman karyawan.
     $daftar = kumpulan pesanan, $jenis = 'bayar' (tombol Proses bayar + Hapus) atau 'selesai' (tombol Cetak struk + Tandai selesai) --}}
<table class="tabel">
  <thead>
    <tr>
      <th>No. pesanan</th>
      <th>Meja</th>
      <th>Atas nama</th>
      <th>Waktu</th>
      <th>Menu</th>
      <th>Total</th>
      <th>Aksi</th>
    </tr>
  </thead>
  <tbody>
    @forelse ($daftar as $pesanan)
      <tr>
        <td><b>#{{ $pesanan->id_pesanan }}</b></td>
        <td>{{ $pesanan->meja->nomor_meja }}</td>
        <td>{{ $pesanan->nama_pelanggan ?: '-' }}</td>
        <td>
          {{ $pesanan->waktu_pesan->format('H:i') }}
          @if ($jenis === 'bayar')
            <!-- Lama menunggu, supaya karyawan bisa mengira-ngira apakah pemesannya masih datang -->
            <br><small>({{ $pesanan->waktu_pesan->locale('id')->diffForHumans(null, true) }} lalu)</small>
          @endif
        </td>
        <td>
          @foreach ($pesanan->detail as $detail)
            <div class="item-pesanan">
              {{ $detail->jumlah }}x {{ $detail->nama_menu }}
              @if ($detail->catatan)
                <small>Catatan: {{ $detail->catatan }}</small>
              @endif
            </div>
          @endforeach
        </td>
        <td>Rp{{ number_format($pesanan->total, 0, ',', '.') }}</td>
        <td>
          @if ($jenis === 'bayar')
            <div class="aksi-pesanan">
              <a href="{{ route('karyawan.bayar', $pesanan) }}" class="btn-kecil"><i class="bi bi-cash-coin"></i>Proses bayar</a>
              <button type="button" class="btn-kecil hapus btn-hapus-pesanan"
                data-url="{{ route('karyawan.pesanan.hapus', $pesanan) }}"
                data-nomor="{{ $pesanan->id_pesanan }}"
                data-nama="{{ $pesanan->nama_pelanggan ?: '-' }}"><i class="bi bi-trash"></i>Hapus</button>
            </div>
          @else
            <div class="aksi-pesanan">
              <a href="{{ route('karyawan.struk', $pesanan) }}" class="btn-kecil"><i class="bi bi-printer"></i>Cetak struk</a>
              <button type="button" class="btn-kecil btn-selesai"
                data-url="{{ route('karyawan.selesai', $pesanan) }}"
                data-nomor="{{ $pesanan->id_pesanan }}"><i class="bi bi-check2-circle"></i>Tandai selesai</button>
            </div>
          @endif
        </td>
      </tr>
    @empty
      <tr>
        <td colspan="7" class="kosong">Belum ada pesanan.</td>
      </tr>
    @endforelse
  </tbody>
</table>