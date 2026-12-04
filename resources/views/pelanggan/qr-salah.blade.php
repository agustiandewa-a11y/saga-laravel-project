@extends('layouts.pelanggan', ['langkah' => 1])

@section('judul', 'QR Code tidak dikenali')

@section('isi')
      <!-- Tampil kalau kode di QR tidak ada di tabel meja (sesuai sequence Scan QR Meja) -->
      <div class="plg-sapa">
        <h1>QR Code tidak dikenali</h1>
        <p>Pastikan kamu memindai QR yang tertempel di meja Cafe Saga, atau minta bantuan kasir.</p>
      </div>
@endsection