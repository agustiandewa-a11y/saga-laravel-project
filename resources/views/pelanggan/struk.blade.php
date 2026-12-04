@extends('layouts.pelanggan', ['langkah' => 5])

@section('judul', 'Struk pesanan #' . $pesanan->id_pesanan)

@section('isi')
      @php $bayar = $pesanan->pembayaran; @endphp

      <!-- ===== Struk (sesuai sequence Terima Struk Digital: data pesanan + data pembayaran) ===== -->
      <section class="panel struk">
        <div class="struk-kepala">
          <b>Cafe Saga</b>
          <span>Struk pesanan #{{ $pesanan->id_pesanan }}</span>
        </div>

        <dl class="struk-info">
          <dt>Meja</dt>     <dd>{{ $pesanan->meja->nomor_meja }}</dd>
          <dt>Dipesan</dt>  <dd>{{ $pesanan->waktu_pesan->format('d/m/Y H:i') }}</dd>
          <dt>Dibayar</dt>  <dd>{{ $bayar->waktu_bayar->format('d/m/Y H:i') }}</dd>
          <dt>Kasir</dt>    <dd>{{ $bayar->kasir->nama ?? '-' }}</dd>
          <dt>Status</dt>   <dd>{{ ucfirst($pesanan->status) }}</dd>
        </dl>

        <!-- Rincian menu: harga dari detail_pesanan (harga saat dipesan) -->
        <table class="struk-tabel">
          @foreach ($pesanan->detail as $detail)
            <tr>
              <td>
                {{ $detail->jumlah }}x {{ $detail->menu->nama_menu }}
                @if ($detail->catatan)
                  <small>{{ $detail->catatan }}</small>
                @endif
              </td>
              <td>Rp{{ number_format($detail->harga_jual * $detail->jumlah, 0, ',', '.') }}</td>
            </tr>
          @endforeach
          <tr class="struk-garis">
            <td><b>Total</b></td>
            <td><b>Rp{{ number_format($pesanan->total, 0, ',', '.') }}</b></td>
          </tr>
          <tr>
            <td>Bayar ({{ $bayar->metode === 'QRIS' ? 'QRIS' : 'Tunai' }})</td>
            <td>Rp{{ number_format($bayar->nominal, 0, ',', '.') }}</td>
          </tr>
          <tr>
            <td>Kembalian</td>
            <td>Rp{{ number_format($bayar->kembalian, 0, ',', '.') }}</td>
          </tr>
        </table>

        <p class="struk-penutup">Terima kasih sudah berkunjung ke Cafe Saga.</p>
      </section>

      <!-- Tombol di bawah ini tidak ikut tercetak -->
      <div class="struk-tombol">
        <button type="button" class="btn btn-utama" onclick="window.print()"><i class="bi bi-printer"></i>Cetak atau simpan PDF</button>
        <a href="{{ route('pelanggan.status', $pesanan) }}" class="plg-tautan"><i class="bi bi-arrow-left"></i>Kembali ke status pesanan</a>
      </div>
@endsection