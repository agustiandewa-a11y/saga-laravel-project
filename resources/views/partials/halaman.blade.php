{{-- Baris pindah halaman di bawah tabel. Dipakai dengan:
     @include('partials.halaman', ['data' => $daftar..., 'satuan' => 'bahan']) --}}
<div class="halaman-tabel">
  <span>Menampilkan {{ $data->firstItem() ?? 0 }}-{{ $data->lastItem() ?? 0 }} dari {{ $data->total() }} {{ $satuan }}</span>

  @if ($data->lastPage() > 1)
    <div class="tombol-halaman">
      @if ($data->onFirstPage())
        <span class="btn-kecil mati"><i class="bi bi-chevron-left"></i></span>
      @else
        <a class="btn-kecil" href="{{ $data->previousPageUrl() }}" aria-label="Halaman sebelumnya"><i class="bi bi-chevron-left"></i></a>
      @endif

      @for ($h = 1; $h <= $data->lastPage(); $h++)
        <a class="btn-kecil {{ $h === $data->currentPage() ? 'aktif' : '' }}" href="{{ $data->url($h) }}">{{ $h }}</a>
      @endfor

      @if ($data->hasMorePages())
        <a class="btn-kecil" href="{{ $data->nextPageUrl() }}" aria-label="Halaman berikutnya"><i class="bi bi-chevron-right"></i></a>
      @else
        <span class="btn-kecil mati"><i class="bi bi-chevron-right"></i></span>
      @endif
    </div>
  @endif
</div>