@extends('layouts.pelanggan', ['langkah' => 1])

@section('judul', 'Menu')

@section('isi')
      <div class="plg-sapa">
        <h1>Mau pesan apa hari ini?</h1>
        <p>Pilih menu dan kirim pesanan, lalu bayar di kasir. Pesananmu dibuat setelah pembayaran dikonfirmasi.</p>
      </div>

      <!-- Pintasan kategori (bisa digeser ke samping) -->
      <nav class="plg-kategori" aria-label="Kategori menu">
        @foreach ($daftarMenu as $kategori => $menuKategori)
          <a href="#kat-{{ $loop->index }}">{{ $kategori }}</a>
        @endforeach
      </nav>

      <!-- Daftar menu per kategori -->
      @forelse ($daftarMenu as $kategori => $menuKategori)
        <section class="plg-kelompok" id="kat-{{ $loop->index }}">
          <h2>{{ $kategori }}</h2>
          <ul class="plg-daftar">
            @foreach ($menuKategori as $menu)
              <li class="{{ $menu->status === 'habis' ? 'habis' : '' }}">
                <div>
                  <b>{{ $menu->nama_menu }}</b>
                  @if (str_contains($menu->nama_menu, 'Ice/Hot'))
                    <small>Tulis ice atau hot di catatan pesanan</small>
                  @endif
                </div>
                <div class="plg-harga">
                  @if ($menu->status === 'habis')
                    <span class="status habis">Habis</span>
                  @else
                    Rp{{ number_format($menu->harga_jual, 0, ',', '.') }}
                  @endif
                </div>
              </li>
            @endforeach
          </ul>
        </section>
      @empty
        <p class="plg-kosong">Menu belum tersedia. Silakan tanya ke kasir.</p>
      @endforelse
@endsection