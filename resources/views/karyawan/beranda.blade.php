<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Karyawan - Cafe Saga</title>
  <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body>
  <main class="konten">
    <h1 class="judul-halaman">Halo, {{ auth()->user()->nama }}</h1>
    <p class="tanggal">Halaman karyawan sedang dibuat.</p>
    <form method="POST" action="{{ route('logout') }}" style="margin-top:20px">
      @csrf
      <button type="submit" class="btn btn-lembut">Logout</button>
    </form>
  </main>
</body>
</html>