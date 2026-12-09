<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Kode atur ulang kata sandi</title>
</head>
<body style="margin:0; padding:24px; background:#f6f3ee; font-family:Arial, sans-serif; color:#1f2a22;">
  <div style="max-width:460px; margin:0 auto; background:#ffffff; border-radius:12px; padding:28px;">
    <h2 style="margin:0 0 12px; color:#123821;">Cafe Saga</h2>
    <p>Halo {{ $nama }},</p>
    <p>Ada permintaan untuk mengatur ulang kata sandi akun owner Cafe Saga. Masukkan kode berikut di halaman verifikasi:</p>

    <p style="font-size:32px; font-weight:bold; letter-spacing:8px; text-align:center; margin:24px 0; color:#123821;">
      {{ $kode }}
    </p>

    <p>Kode ini berlaku <b>10 menit</b> dan hanya bisa dipakai satu kali.</p>
    <p style="color:#777777; font-size:13px;">Kalau Anda tidak merasa meminta kode ini, abaikan email ini. Kata sandi Anda tidak akan berubah.</p>
  </div>
</body>
</html>