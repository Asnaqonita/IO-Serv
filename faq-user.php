<?php
/**
 * ============================================================================
 * HALAMAN PERTANYAAN UMUM (FAQ) & TIKET BANTUAN (faq-user.php)
 * ============================================================================
 * Halo Tim! File ini adalah halaman khusus FAQ yang dibuka ketika pengunjung
 * mengklik menu "FAQ" dari halaman selain Beranda.
 *
 * ALUR KERJA FILE INI:
 * 1. Mengambil data profil user yang sedang login (jika ada) agar input Nama
 *    dan Email pada form Kirim Tiket Pertanyaan di sebelah kanan langsung terisi.
 * 2. Menampilkan daftar tanya-jawab umum (`.faql`) di sebelah kiri dan
 *    kotak formulir Kirim Tiket Pertanyaan (`#tktForm`) di sebelah kanan.
 * ============================================================================
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/process/get-profil.php';
$idPenggunaSesi = $_SESSION['user']['id_user'] ?? $_SESSION['user_id'] ?? null;
if (!empty($idPenggunaSesi) && ctype_digit((string)$idPenggunaSesi)) {
    $profilPengguna = getFreshUserProfile($koneksiDatabase, (int)$idPenggunaSesi);
}
$awalanJalur      = '';
$daftarTanyaJawab = $daftarTanyaJawab ?? [];
$profilPengguna   = !empty($profilPengguna) ? $profilPengguna : ($_SESSION['user'] ?? []);
include __DIR__ . '/includes/header.php';
?>
<!-- PENJELASAN ELEMEN DI HALAMAN FAQ INI:
     1. Tag <details class="qa"> dan <summary>:
        Ini adalah fitur bawaan HTML5 untuk membuat kotak tanya-jawab (akordeon) yang bisa dibuka-tutup
        saat pertanyaannya (<summary>) diklik, tanpa perlu koding JavaScript tambahan!
        Atribut `open` pada item pertama (`$indeksUrutan === 0 ? 'open' : ''`) membuat pertanyaan nomor 1
        otomatis terbuka saat halaman pertama kali dimuat.
     2. Atribut `hidden` pada <div class="tk-done" id="tkDone" hidden>:
        Menyembunyikan kartu "Tiket terkirim" di awal. Nanti setelah user mengisi form #tktForm dan klik
        "Kirim Tiket", JavaScript akan menyembunyikan form (#tkWrap.hidden = true) dan memunculkan
        kartu nomor tiket ini (#tkDone.hidden = false). -->
<section class="page active" id="page-faq">
<section class="faqsec active" id="faq">
  <div class="faqin">
    <div class="faql">
      <h2 class="sec-title" data-i18n="faq_t">Pertanyaan Umum</h2>
      <?php if (!empty($daftarTanyaJawab)): ?>
        <?php foreach ($daftarTanyaJawab as $indeksUrutan => $itemTanyaJawab): ?>
          <details class="qa" <?= $indeksUrutan === 0 ? 'open' : '' ?>>
            <summary><?= htmlspecialchars($itemTanyaJawab['pertanyaan'] ?? '') ?></summary>
            <p><?= htmlspecialchars($itemTanyaJawab['jawaban'] ?? '') ?></p>
          </details>
        <?php endforeach; ?>
      <?php else: ?>
        <details class="qa" open><summary data-i18n="q1">Siapa saja yang dapat mengajukan?</summary><p data-i18n="a1">Civitas PNJ (dosen, tenaga kependidikan, mahasiswa) untuk Outbound dan PDLN. Pihak eksternal atau luar negeri mengajukan lewat Inbound.</p></details>
        <details class="qa"><summary data-i18n="q2">Berapa lama proses verifikasi?</summary><p data-i18n="a2">Verifikasi awal umumnya 3–5 hari kerja setelah seluruh dokumen dinyatakan lengkap.</p></details>
        <details class="qa"><summary data-i18n="q3">Format dokumen apa yang diterima?</summary><p data-i18n="a3">PDF, JPG, atau PNG dengan ukuran maksimal 5 MB per berkas.</p></details>
        <details class="qa"><summary data-i18n="q4">Apakah pengajuan bisa diubah setelah dikirim?</summary><p data-i18n="a4">Tidak. Pengajuan yang sudah dikirim tidak dapat diubah. Jika ada kesalahan setelah submit, hubungi admin atau helpdesk lewat form tiket di halaman ini untuk meminta pembatalan, lalu buat pengajuan baru dengan data yang benar.</p></details>
        <details class="qa"><summary data-i18n="q5">Bagaimana jika pesertanya lebih dari satu?</summary><p data-i18n="a5">Pilih Ya pada pertanyaan peserta lainnya, lalu tambahkan data setiap peserta. Maksimal 10 orang per pengajuan.</p></details>
      <?php endif; ?>
    </div>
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
