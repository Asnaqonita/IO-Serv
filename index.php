<?php
/**
 * ============================================================================
 * HALAMAN BERANDA UTAMA / LANDING PAGE (index.php)
 * ============================================================================
 * Halo Tim! Ini adalah halaman pertama yang dilihat pengunjung saat membuka
 * aplikasi I/O Service PNJ (`http://localhost/PBL-IO_SERVICE/`).
 *
 * ALUR KERJA FILE INI:
 * 1. Menyalakan session PHP dan mengambil data profil terbaru pengguna dari
 *    database (jika sudah login) lewat `getFreshUserProfile()` agar nama & email
 *    di form Tiket Bantuan bawah langsung terisi otomatis (auto-fill).
 * 2. Memanggil `includes/header.php` untuk menampilkan navbar atas dan drawer akun.
 * 3. Menampilkan 5 bagian utama Beranda:
 *    - Bagian A (`.hero`)   : Ucapan selamat datang, tombol Login/Akun Saya, dan
 *                             galeri slider 5 foto kegiatan internasional (`#galTrack`).
 *    - Bagian B (`.ticker`) : Pita teks berjalan otomatis di bawah banner.
 *    - Bagian C (`.svc`)    : 3 Kartu pilihan layanan (01 Outbound, 02 Inbound, 03 PDLN).
 *    - Bagian D (`.flow`)   : Penjelasan 4 tahap alur pengajuan dokumen (1 s/d 4).
 *    - Bagian E (`#faq`)    : Daftar Pertanyaan Umum (akordeon buka-tutup) di kiri
 *                             dan Formulir Kirim Tiket Pertanyaan (`#tktForm`) di kanan.
 * 4. Memanggil `includes/footer.php` untuk menutup halaman dan memuat `assets/script.js`.
 * ============================================================================
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Panggil file get-profil.php supaya kita bisa memakai fungsi getFreshUserProfile()
require_once __DIR__ . '/process/get-profil.php';

// Cek apakah ada user yang sedang login (cek dari $_SESSION).
// Kalau ada dan ID-nya berupa angka valid (ctype_digit), tarik biodata terbarunya dari database
// supaya kotak input "Nama" dan "Email" di form Tiket Bantuan bawah langsung terisi otomatis!
$idPenggunaSesi = $_SESSION['user']['id_user'] ?? $_SESSION['user_id'] ?? null;
if (!empty($idPenggunaSesi) && ctype_digit((string)$idPenggunaSesi)) {
    $profilPengguna = getFreshUserProfile($koneksiDatabase, (int)$idPenggunaSesi);
}
// Karena index.php berada di folder paling luar (root), awalan path foldernya kosong ('')
$awalanJalur    = '';
$daftarTanyaJawab = require __DIR__ . '/includes/faq-items.php';
$profilPengguna = !empty($profilPengguna) ? $profilPengguna : ($_SESSION['user'] ?? []);
include __DIR__ . '/includes/header.php';
?>
<!-- Penjelasan atribut yang sering muncul di HTML bawah ini:
     1. data-i18n="nama_kunci"    : Penanda untuk fitur ganti bahasa (ID <-> EN). Saat tombol EN diklik,
                                    JavaScript akan mencari teks bahasa Inggris di kamus EN berdasarkan kunci ini.
     2. data-i18n-ph="nama_kunci" : Sama seperti data-i18n, tapi khusus untuk menerjemahkan teks bayangan (placeholder) di dalam kotak input.
     3. data-go="nama_halaman"    : Penanda tujuan pindah halaman (misal data-go="outbound"). Saat tombol ini diklik,
                                    JavaScript akan mengecek apakah user sudah login; kalau belum, munculkan pop-up Wajib Login!
     4. style="--img:url(...)"    : Variabel CSS untuk memasang foto latar belakang pada masing-masing kartu slide galeri. -->
<section class="page active" id="page-home">
  <!-- BAGIAN A: HERO BANNER & SLIDER GALERI FOTO KEGIATAN -->
  <div class="hero">
    <div class="hero-l">
      <h1>Welcome</h1>
      <p class="lead" data-i18n="h_lead">Satu pintu untuk urusan perjalanan dan kunjungan lintas negara civitas Politeknik Negeri Jakarta. Ajukan, pantau, dan ambil dokumen tanpa antre.</p>
      <button type="button" class="btn slate" id="heroLogin">LOGIN</button>
    </div>
    <div class="hero-r">
      <div class="band">
        <div class="track" id="galTrack">
          <figure class="slide" tabindex="0">
            <div class="pic p1" data-slot="1" style="--img:url('<?= $awalanJalur ?>../assets/images/1.jpg')"></div>
            <figcaption><b data-i18n="g1t">Program Magang ke Jepang</b><span data-i18n="g1d">PNJ dan Prefektur Mie membuka peluang magang bagi mahasiswa.</span></figcaption>
          </figure>
          <figure class="slide" tabindex="0">
            <div class="pic p2" data-slot="2" style="--img:url('<?= $awalanJalur ?>../assets/images/2.jpg')"></div>
            <figcaption><b data-i18n="g2t">Kerja Sama Vokasi China–Indonesia</b><span data-i18n="g2d">Seminar dan penandatanganan kerja sama di kantor pusat Houpu International, Wuhan.</span></figcaption>
          </figure>
          <figure class="slide" tabindex="0">
            <div class="pic p3" data-slot="3" style="--img:url('<?= $awalanJalur ?>../assets/images/3.jpeg')"></div>
            <figcaption><b data-i18n="g3t">Empat Penghargaan Diktisaintek 2026</b><span data-i18n="g3d">PNJ berkomitmen pada kinerja yang berdampak bagi masyarakat.</span></figcaption>
          </figure>
          <figure class="slide" tabindex="0">
            <div class="pic p4" data-slot="4" style="--img:url('<?= $awalanJalur ?>../assets/images/4.jpg')"></div>
            <figcaption><b data-i18n="g4t">Kolaborasi PNJ–NUU Taiwan</b><span data-i18n="g4d">Kerja sama dengan National United University membuka peluang belajar dan magang di luar negeri.</span></figcaption>
          </figure>
          <figure class="slide" tabindex="0">
            <div class="pic p5" data-slot="5" style="--img:url('<?= $awalanJalur ?>../assets/images/5.jpg')"></div>
            <figcaption><b data-i18n="g5t">Kolaborasi PNJ, LiuGong, dan LVTC</b><span data-i18n="g5d">MoA dengan mitra China untuk mendirikan Customer Experience Center (CEC).</span></figcaption>
          </figure>
        </div>
      </div>
      <!-- Tombol Geser Galeri (Kiri/Kanan) dan Indikator Nomor Foto (01 / 05) -->
      <div class="gctl">
        <button type="button" id="galPrev" aria-label="Previous"><svg width="14" height="14" viewBox="0 0 14 14"><path d="M9 2L4 7l5 5" fill="none" stroke="currentColor" stroke-width="2"/></svg></button>
        <button type="button" id="galNext" aria-label="Next"><svg width="14" height="14" viewBox="0 0 14 14"><path d="M5 2l5 5-5 5" fill="none" stroke="currentColor" stroke-width="2"/></svg></button>
        <span class="cnt" id="galCnt">01 / 05</span><i class="bar"></i>
      </div>
    </div>
  </div>
  <!-- BAGIAN B: PITA TEKS BERJALAN (MARQUEE TICKER) -->
  <div class="ticker" aria-hidden="true"><div class="tk" id="tk"></div></div>
  <!-- BAGIAN C: 3 KARTU LAYANAN UTAMA (OUTBOUND, INBOUND, PDLN) -->
  <div class="svc">
    <h2 class="sec-title" data-i18n="s_svc">Layanan</h2>
    <div class="cards">
      <button type="button" class="card" data-go="outbound">
        <span class="big">01</span>
        <h3>Outbound</h3>
        <p data-i18n="c_out">Civitas PNJ mengurus dokumen yang butuh izin negara: paspor, visa, dan surat izin keluar negeri.</p>
        <span class="go" data-i18n="c_go">BUKA FORM</span>
      </button>
      <button type="button" class="card y" data-go="inbound">
        <span class="big">02</span>
        <h3>Inbound</h3>
        <p data-i18n="c_in">Pihak eksternal dan luar negeri mengajukan kunjungan, kolaborasi, atau kegiatan di PNJ.</p>
        <span class="go" data-i18n="c_go">BUKA FORM</span>
      </button>
      <button type="button" class="card" data-go="pdln">
        <span class="big">03</span>
        <h3>PDLN</h3>
        <p data-i18n="c_pdln">Pengajuan Perjalanan Dinas Luar Negeri untuk seminar, studi banding, pelatihan, dan riset.</p>
        <span class="go" data-i18n="c_go">BUKA FORM</span>
      </button>
    </div>
  </div>
  <!-- BAGIAN D: 4 LANGKAH ALUR PENGAJUAN DOKUMEN -->
  <div class="flow">
    <h2 data-i18n="s_flow">Alur Pengajuan</h2>
    <div class="steps">
      <div class="step"><div class="n">1</div><h4 data-i18n="st1">Isi form</h4><p data-i18n="st1d">Pilih layanan, lengkapi data dan unggah dokumen.</p></div>
      <div class="step"><div class="n">2</div><h4 data-i18n="st2">Verifikasi</h4><p data-i18n="st2d">Petugas memeriksa kelengkapan dan kesesuaian berkas.</p></div>
      <div class="step"><div class="n">3</div><h4 data-i18n="st3">Persetujuan</h4><p data-i18n="st3d">Pimpinan menyetujui, atau meminta perbaikan jika perlu.</p></div>
      <div class="step"><div class="n">4</div><h4 data-i18n="st4">Dokumen terbit</h4><p data-i18n="st4d">Unduh surat dan dokumen hasil pengajuan dari akunmu.</p></div>
    </div>
  </div>

<!-- ============ BAGIAN E: PERTANYAAN UMUM (FAQ) + FORM TIKET BANTUAN ============ -->
<section class="faqsec" id="faq">
  <div class="faqin">
  <!-- Kolom Kiri: Daftar Tanya Jawab (Akordeon) -->
  <div class="faql">
    <h2 class="sec-title" data-i18n="faq_t">Pertanyaan Umum</h2>
    <?php foreach ($daftarTanyaJawab as $indeksUrutan => $itemTanyaJawab): ?>
      <details class="qa" <?= $indeksUrutan === 0 ? 'open' : '' ?>>
        <summary data-i18n="<?= htmlspecialchars($itemTanyaJawab['question_key'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($itemTanyaJawab['question'], ENT_QUOTES, 'UTF-8') ?></summary>
        <p data-i18n="<?= htmlspecialchars($itemTanyaJawab['answer_key'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($itemTanyaJawab['answer'], ENT_QUOTES, 'UTF-8') ?></p>
      </details>
    <?php endforeach; ?>
  </div>
  <!-- Kolom Kanan: Formulir Kirim Tiket Pertanyaan ke Helpdesk KUI -->
  <aside class="tkt" id="tkt">
    <div id="tkWrap">
      <h3 data-i18n="tk_t">Tidak menemukan jawabanmu?</h3>
      <p data-i18n="tk_d">Kirim tiket pertanyaan. Jawabannya kami kirim ke email-mu.</p>
      <form id="tktForm" action="process/ticket-submit.php" method="POST" novalidate>
        <div class="grid">
          <div class="f"><label data-i18n="tk_nama">Nama</label><input type="text" name="nama_lengkap" required data-auto="name" value="<?= htmlspecialchars((string)($profilPengguna['nama_lengkap'] ?? '')) ?>"></div>
          <div class="f"><label data-i18n="tk_email">Email</label><input type="email" name="email" required data-auto="email" placeholder="nama@email.com" value="<?= htmlspecialchars((string)($profilPengguna['email'] ?? '')) ?>"></div>
          <div class="f full"><label data-i18n="tk_topik">Topik</label>
            <select name="subjek" required><option value="" data-i18n="sel_pilih">Pilih…</option><option value="Outbound">Outbound</option><option value="Inbound">Inbound</option><option value="PDLN">PDLN</option><option value="Akun & Login" data-i18n="tk_akun">Akun &amp; Login</option><option value="Dokumen & Upload" data-i18n="tk_dok">Dokumen &amp; Upload</option><option value="Lainnya" data-i18n="k_lain">Lainnya</option></select></div>
          <div class="f full"><label data-i18n="tk_isi">Isi Pertanyaan</label><textarea name="pesan" required placeholder="Tulis pertanyaanmu selengkap mungkin..." data-i18n-ph="tk_ph"></textarea></div>
        </div>
        <button type="submit" class="btn main" data-i18n="tk_kirim">Kirim Tiket</button>
      </form>
    </div>
    <!-- Tampilan Konfirmasi setelah Tiket Berhasil Dikirim -->
    <div class="tk-done" id="tkDone" hidden>
      <span class="tk-no" id="tkNo"></span>
      <h3 data-i18n="tk_ok">Tiket terkirim</h3>
      <p data-i18n="tk_ok_d">Jawaban akan dikirim ke email berikut:</p>
      <span class="mail" id="tkMail"></span>
      <button type="button" class="btn ghost" id="tkAgain" data-i18n="tk_again">Kirim Tiket Lain</button>
    </div>
  </aside>
  </div>
</section>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
