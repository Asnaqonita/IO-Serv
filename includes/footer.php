<?php
/**
 * ============================================================================
 * FOOTER, MODAL WAJIB LOGIN, & JEMBATAN DATA PHP KE JS (includes/footer.php)
 * ============================================================================
 * Halo Tim! File ini dipasang di bagian paling bawah setiap halaman user.
 * Tugasnya bukan cuma menampilkan tulisan copyright footer, tapi juga:
 *
 * ALUR KERJA FILE INI:
 * 1. Mengambil data user yang sedang login dari `$_SESSION['user']` serta
 *    pesan notifikasi sekali-tampil (`$_SESSION['error']` & `$_SESSION['success']`).
 * 2. Menghapus (`unset`) pesan notifikasi dari session setelah diambil supaya
 *    pesan toast tidak muncul berulang-ulang saat halaman di-refresh.
 * 3. Menyediakan elemen HTML Pop-up Modal "Pemberitahuan: Login Diperlukan"
 *    (`#loginModal`) yang akan muncul otomatis kalau pengunjung yang belum
 *    login mencoba mengklik menu Outbound, Inbound, PDLN, atau Profil.
 * 4. Meneruskan data session PHP ke variabel global JavaScript (`window.APP_PREFIX`,
 *    `window.PHP_SESSION_USER`, `window.AUTH_STATE`) lalu memuat `assets/script.js`.
 * ============================================================================
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$prefix = $prefix ?? '';

// 1. Ambil data profil user yang sedang aktif beserta pesan flash notifikasi:
// - is_array($_SESSION['user']) memastikan data user di session benar-benar berbentuk kumpulan data (array), bukan kosong.
// - $_SESSION['error'] dan $_SESSION['success'] disebut "Flash Message" (pesan kilat sekali pakai),
//   misalnya pesan "Selamat datang kembali!" setelah login.
// - Kenapa langsung dihapus dengan unset($_SESSION['error'], $_SESSION['success'])?
//   Supaya setelah pesan itu diambil untuk ditampilkan 1 kali di layar, pesannya hilang dan tidak muncul terus saat halaman di-refresh!
$phpSessionUser  = (!empty($_SESSION['user']) && is_array($_SESSION['user'])) ? $_SESSION['user'] : null;
$isLoggedIn      = !empty($phpSessionUser['id_user'] ?? $_SESSION['user_id'] ?? $_SESSION['id_user'] ?? null);
$activeRole      = $phpSessionUser['role'] ?? $_SESSION['role'] ?? '';
$phpFlashError   = $_SESSION['error'] ?? null;
$phpFlashSuccess = $_SESSION['success'] ?? null;
unset($_SESSION['error'], $_SESSION['success']);

// 2. Trik Anti-Cache JS & Pengaman JSON:
// - filemtime($jsPath) mengambil waktu terakhir script.js diedit agar browser selalu memuat script.js terbaru.
// - $jsonFlags (JSON_HEX_TAG | ...) adalah pengaman ketika mengubah variabel PHP menjadi objek JavaScript (json_encode):
//   ia mengubah tanda <, >, &, ', dan " menjadi kode aman supaya tidak merusak tag <script> di HTML.
$jsPath    = __DIR__ . '/../assets/script.js';
$jsVer     = file_exists($jsPath) ? filemtime($jsPath) : time();
$jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
?>
</main>
<footer><b>I/O Service</b> · <span data-i18n="ft">Layanan internasional terpadu Politeknik Negeri Jakarta</span></footer>

<!-- ============ MODALS (POP-UP PEMBERITAHUAN) ============ -->
<!-- Modal Notifikasi Wajib Login: Muncul otomatis ketika user belum login tapi klik menu form layanan -->
<div class="modal" id="loginModal" role="dialog" aria-modal="true" aria-labelledby="loginModalTitle">
  <div class="mbox login-notice-box">
    <button type="button" class="x" data-close aria-label="Tutup">✕</button>

    <!-- Judul dengan Ikon Tanda Seru -->
    <div class="login-notice-head">
      <span class="login-notice-ico" aria-hidden="true">!</span>
      <h2 id="loginModalTitle" class="login-notice-title">Pemberitahuan: Login Diperlukan</h2>
    </div>

    <!-- Pesan Peringatan -->
    <h1 class="login-notice-msg">
      Maaf, Anda tidak dapat mengisi formulir sebelum login. Silahkan masuk untuk melanjutkan pengurusan dokumen Anda
    </h1>

    <!-- Tombol Arahkan Langsung ke Halaman process/auth-login.php -->
    <div class="login-notice-act">
      <a href="<?= $prefix ?>process/auth-login.php" class="btn main login-notice-btn">
        LOGIN
      </a>
    </div>
  </div>
</div>
<!-- Wadah tempat munculnya pesan notifikasi melayang (toast) dan tooltip grafik -->
<div class="toasts" id="toasts" aria-live="polite"></div>
<div class="tip" id="tip" role="tooltip" hidden></div>

<!-- ============ JEMBATAN DATA PHP KE JAVASCRIPT ============ -->
<!-- Mengirimkan data session PHP ke variabel window.* agar bisa dibaca oleh assets/script.js -->
<script>
  window.APP_PREFIX        = <?= json_encode($prefix, $jsonFlags) ?>;
  window.PHP_SESSION_USER  = <?= json_encode($phpSessionUser, $jsonFlags) ?>;
  window.PHP_FLASH_ERROR   = <?= json_encode($phpFlashError, $jsonFlags) ?>;
  window.PHP_FLASH_SUCCESS = <?= json_encode($phpFlashSuccess, $jsonFlags) ?>;

  window.AUTH_STATE = {
    isLoggedIn: <?= !empty($phpSessionUser['id_user'] ?? $_SESSION['id_user'] ?? null) ? 'true' : 'false' ?>,
    role: <?= json_encode($phpSessionUser['role'] ?? $_SESSION['role'] ?? '') ?>
  };
</script>
<script src="<?= $prefix ?>assets/script.js?v=<?= $jsVer ?>"></script>
</body>
</html>