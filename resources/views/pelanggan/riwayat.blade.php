@extends('layouts.pelanggan', ['langkah' => 0])

@section('judul', 'Riwayat pesanan')

@section('isi')
      <div class="plg-sapa">
        <h1>Riwayat pesanan</h1>
        <p>Pesanan yang pernah kamu kirim dari perangkat ini.</p>
      </div>

      @if ($daftarPesanan->isEmpty())
        <!-- Belum ada riwayat (sesuai sequence Lihat Riwayat Pesanan) -->
        <div class="plg-kosong">
          <p>Belum ada riwayat pesanan.</p>
          @if (session('meja'))
            <a href="{{ route('pelanggan.menu', session('meja.kode')) }}" class="btn btn-utama btn-auto">Lihat menu</a>
          @endif
        </div>
      @else
        <!-- Klik salah satu pesanan untuk melihat rinciannya di halaman status -->
        <ul class="plg-daftar">
          @foreach ($daftarPesanan as $pesanan)
            <li>
              <div>
                <b>Pesanan #{{ $pesanan->id_pesanan }}</b>
                <small>Meja {{ $pesanan->meja->nomor_meja }}, {{ $pesanan->waktu_pesan->format('d/m/Y H:i') }}</small>
                <small>Rp{{ number_format($pesanan->total, 0, ',', '.') }}, {{ ucfirst($pesanan->status) }}</small>
              </div>
              <a href="{{ route('pelanggan.status', $pesanan) }}" class="btn-kecil">Lihat rincian</a>
            </li>
          @endforeach
        </ul>

        @if (session('meja'))
          <a href="{{ route('pelanggan.menu', session('meja.kode')) }}" class="plg-tautan"><i class="bi bi-arrow-left"></i>Kembali ke menu</a>
        @endif
      @endif
@endsection