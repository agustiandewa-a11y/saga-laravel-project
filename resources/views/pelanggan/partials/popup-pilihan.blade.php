{{-- Pop up pilihan menu. Dipakai di halaman menu (tombol +) dan di keranjang (tombol Edit).
     Tombol pembukanya memakai class "btn-pilihan" dan membawa data menu di atribut data-menu. --}}

<div class="overlay" id="popupPilihan" role="dialog" aria-modal="true" aria-labelledby="namaPilihan">
  <form method="POST" action="" class="pilihan" id="formPilihan">
    @csrf
    <!-- Terisi hanya saat Edit: kode baris keranjang yang sedang diubah -->
    <input type="hidden" name="baris" id="barisPilihan" value="">

    <div class="pilihan-isi" id="isiPilihan">
      <button type="button" class="pilihan-tutup" id="tutupPilihan" aria-label="Tutup"><i class="bi bi-x-lg"></i></button>

      <div class="pilihan-foto" id="wadahFotoPilihan" hidden><img src="" alt="" id="fotoPilihan"></div>

      <div class="pilihan-judul">
        <h3 id="namaPilihan"></h3>
        <span id="hargaPilihan"></span>
      </div>

      <!-- Suhu, tingkat kemanisan, es batu: isinya diatur di app/Models/Menu.php -->
      @foreach (\App\Models\Menu::PILIHAN as $kelompok => $aturan)
        <fieldset class="pilihan-kelompok" data-kelompok="{{ $kelompok }}">
          <legend>{{ $aturan['judul'] }}</legend>
          @foreach ($aturan['isi'] as $teks)
            <label class="pilihan-baris">
              <span>{{ $teks }}</span>
              <small>Gratis</small>
              <input type="radio" name="pilihan[{{ $kelompok }}]" value="{{ $teks }}" data-awal="{{ $teks === $aturan['awal'] ? '1' : '' }}">
            </label>
          @endforeach
        </fieldset>
      @endforeach

      <!-- Tambahan: isi kategori Add Ons (contoh: Extra Shot) -->
      @if ($daftarTambahan->isNotEmpty())
        <fieldset class="pilihan-kelompok" data-kelompok="tambahan">
          <legend>Tambahan</legend>
          @foreach ($daftarTambahan as $tambahan)
            <label class="pilihan-baris">
              <span>{{ $tambahan->nama_menu }}</span>
              <small>+Rp{{ number_format($tambahan->harga_jual, 0, ',', '.') }}</small>
              <input type="checkbox" name="tambahan[]" value="{{ $tambahan->id_menu }}" data-harga="{{ (float) $tambahan->harga_jual }}">
            </label>
          @endforeach
        </fieldset>
      @endif

      <div class="pilihan-kelompok">
        <label class="pilihan-label" for="catatanPilihan">Catatan</label>
        <input type="text" name="catatan" id="catatanPilihan" class="input" maxlength="100" placeholder="Catatan (opsional)">
      </div>
    </div>

    <!-- Bagian bawah yang selalu terlihat: total, jumlah, dan tombol simpan -->
    <div class="pilihan-bawah">
      <div class="pilihan-total">
        <div>
          <small>Total</small>
          <b id="totalPilihan" aria-live="polite"></b>
        </div>
        <div class="pilihan-jumlah">
          <button type="button" data-arah="-1" aria-label="Kurangi"><i class="bi bi-dash-lg"></i></button>
          <input type="number" name="jumlah" id="jumlahPilihan" value="1" min="1" max="20" readonly aria-label="Jumlah">
          <button type="button" data-arah="1" aria-label="Tambah"><i class="bi bi-plus-lg"></i></button>
        </div>
      </div>
      <button type="submit" class="btn btn-utama" id="simpanPilihan">Tambah ke keranjang</button>
    </div>
  </form>
</div>

<script>
  (function () {
    const popup   = document.getElementById("popupPilihan");
    const form    = document.getElementById("formPilihan");
    const jumlah  = document.getElementById("jumlahPilihan");
    const tombolSimpan = document.getElementById("simpanPilihan");
    const kelompok = form.querySelectorAll("fieldset[data-kelompok]");
    let menu = null;       // data menu yang sedang dibuka
    let pembuka = null;    // tombol yang tadi ditekan

    function rupiah(angka) {
      return "Rp" + Math.round(angka).toLocaleString("id-ID");
    }

    // Tampilkan atau sembunyikan satu kelompok. Yang disembunyikan tidak ikut terkirim (disabled)
    function aturKelompok(kotak, tampil) {
      kotak.hidden = !tampil;
      kotak.disabled = !tampil;
    }

    // Minuman panas: bagian Es batu hilang. Lalu hitung ulang totalnya
    function perbarui() {
      const suhu = form.querySelector('input[name="pilihan[suhu]"]:checked:enabled');
      const kotakEs = form.querySelector('[data-kelompok="es"]');
      aturKelompok(kotakEs, menu.kelompok.includes("es") && !(suhu && suhu.value === "Hot"));

      let hargaPorsi = menu.harga;
      form.querySelectorAll('input[name="tambahan[]"]:checked:enabled').forEach(function (kotak) {
        hargaPorsi += Number(kotak.dataset.harga);
      });
      document.getElementById("totalPilihan").textContent = rupiah(hargaPorsi * Number(jumlah.value));

      form.querySelector('.pilihan-jumlah [data-arah="-1"]').disabled = Number(jumlah.value) <= 1;
      form.querySelector('.pilihan-jumlah [data-arah="1"]').disabled = Number(jumlah.value) >= 20;
    }

    function buka(tombol) {
      pembuka = tombol;
      menu = JSON.parse(tombol.dataset.menu);
      const edit = Boolean(menu.baris);

      form.action = menu.url;
      document.getElementById("barisPilihan").value = menu.baris || "";
      document.getElementById("namaPilihan").textContent = menu.nama;
      document.getElementById("hargaPilihan").textContent = rupiah(menu.harga);
      document.getElementById("catatanPilihan").value = menu.catatan || "";
      jumlah.value = menu.jumlah || 1;
      tombolSimpan.textContent = edit ? "Simpan perubahan" : "Tambah ke keranjang";
      tombolSimpan.disabled = false;

      const wadahFoto = document.getElementById("wadahFotoPilihan");
      wadahFoto.hidden = !menu.foto;
      if (menu.foto) {
        document.getElementById("fotoPilihan").src = menu.foto;
        document.getElementById("fotoPilihan").alt = menu.nama;
      }

      // Hanya kelompok yang berlaku untuk menu ini yang ditampilkan
      kelompok.forEach(function (kotak) {
        const nama = kotak.dataset.kelompok;
        aturKelompok(kotak, nama === "tambahan" ? menu.tambahan : menu.kelompok.includes(nama));

        kotak.querySelectorAll("input").forEach(function (isian) {
          if (nama === "tambahan") {
            isian.checked = (menu.tambahanLama || []).includes(Number(isian.value));
          } else {
            // Saat Edit pakai pilihan sebelumnya, kalau baru pakai pilihan awal
            const lama = (menu.pilihan || {})[nama];
            isian.checked = lama ? isian.value === lama : isian.dataset.awal === "1";
          }
        });
      });

      perbarui();
      popup.classList.add("tampil");
      document.body.style.overflow = "hidden";
      document.getElementById("isiPilihan").scrollTop = 0;
      document.getElementById("tutupPilihan").focus({ preventScroll: true });
    }

    function tutup() {
      popup.classList.remove("tampil");
      document.body.style.overflow = "";
      if (pembuka) pembuka.focus({ preventScroll: true });
    }

    document.querySelectorAll(".btn-pilihan").forEach(function (tombol) {
      tombol.addEventListener("click", function () { buka(tombol); });
    });

    form.addEventListener("change", perbarui);

    form.querySelectorAll(".pilihan-jumlah button").forEach(function (tombol) {
      tombol.addEventListener("click", function () {
        const baru = Number(jumlah.value) + Number(tombol.dataset.arah);
        jumlah.value = Math.min(20, Math.max(1, baru));
        perbarui();
      });
    });

    // Cegah tombol ditekan dua kali, supaya menu tidak masuk dua kali
    form.addEventListener("submit", function () { tombolSimpan.disabled = true; });

    // Tutup lewat tombol X, area gelap di luar pop up, atau tombol Esc
    document.getElementById("tutupPilihan").addEventListener("click", tutup);
    popup.addEventListener("click", function (e) { if (e.target === popup) tutup(); });
    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape" && popup.classList.contains("tampil")) tutup();
    });
    // Kalau pelanggan menekan tombol kembali di HP, pop up tidak tertinggal dalam keadaan terkunci
    window.addEventListener("pageshow", function (e) { if (e.persisted) tutup(); });
  })();
</script>